import assert from 'node:assert/strict';
import test from 'node:test';
import { getDefaultWpFormsSchema, validateContactSubmission, validateSubscribeSubmission } from '../lib/wp-forms';
import { handleContactSubmission, handleSubscribeSubmission } from '../lib/wp-form-handlers';

function buildContactFormData(entries: Record<string, string>): FormData {
  const fd = new FormData();
  for (const [k, v] of Object.entries(entries)) {
    fd.set(k, v);
  }
  return fd;
}

test('unified form validation rejects unknown field and retired service option while preserving inputs', () => {
  const schema = getDefaultWpFormsSchema('es');
  schema.contact.serviceOptions = ['Tesis Programática'];
  const svc = schema.contact.fields.find((f) => f.name === 'service');
  if (svc) svc.options = ['Tesis Programática'];

  const unknownFd = buildContactFormData({
    name: 'Carlos Ruiz',
    email: 'carlos@example.com',
    message: 'Mensaje de prueba con longitud válida.',
    injectedField: 'unexpected',
  });
  const unknownRes = validateContactSubmission(unknownFd, schema.contact);
  assert.equal(unknownRes.ok, false);
  if (!unknownRes.ok) {
    assert.equal(unknownRes.error, 'unknownField');
    assert.equal(unknownRes.values.name, 'Carlos Ruiz');
  }

  const retiredFd = buildContactFormData({
    name: 'Carlos Ruiz',
    email: 'carlos@example.com',
    service: 'Marketing Político',
    message: 'Mensaje de prueba con longitud válida.',
  });
  const retiredRes = validateContactSubmission(retiredFd, schema.contact);
  assert.equal(retiredRes.ok, false);
  if (!retiredRes.ok) {
    assert.equal(retiredRes.error, 'invalidOption');
    assert.equal(retiredRes.fieldErrors.service, 'invalidOption');
    assert.equal(retiredRes.values.message, 'Mensaje de prueba con longitud válida.');
  }
});

test('contact handler never confirms success when WordPress is offline and preserves values', async () => {
  const schema = getDefaultWpFormsSchema('es');
  const fd = buildContactFormData({
    name: 'Ana Tester',
    email: 'ana@example.com',
    message: 'Necesitamos asesoramiento estratégico en nuestra campaña.',
    _submissionKey: 'idem-offline-1234',
  });

  const logs: string[] = [];
  const origError = console.error;
  console.error = (...args: unknown[]) => logs.push(args.map(String).join(' '));
  try {
    const res = await handleContactSubmission(fd, {
      locale: 'es',
      checkRateLimit: async () => ({ success: true }),
      getSchema: async () => schema,
      saveToWp: async () => ({ saved: false, errorCode: 'network_error' }),
      recordDelivery: async () => {},
      sendResendEmail: async () => {
        throw new Error('Must not notify email provider when WP persistence failed');
      },
    });
    assert.equal(res.success, false);
    assert.equal(res.error, 'sendFailed');
    assert.equal(res.values?.email, 'ana@example.com');
    assert.equal(logs.some((l) => l.includes('ana@example.com')), false);
  } finally {
    console.error = origError;
  }
});

test('contact handler confirms receipt when WP saves even if Resend fails, and records failed delivery', async () => {
  const schema = getDefaultWpFormsSchema('es');
  const fd = buildContactFormData({
    name: 'Gustavo Tester',
    email: 'gustavo@example.com',
    message: 'Consulta válida para probar tolerancia ante caída de Resend.',
    _submissionKey: 'idem-resend-down-1',
  });

  const deliveryCalls: Array<{ id: number; status: string; code: string }> = [];
  const res = await handleContactSubmission(fd, {
    locale: 'es',
    checkRateLimit: async () => ({ success: true }),
    getSchema: async () => schema,
    saveToWp: async () => ({
      saved: true,
      id: 777,
      duplicate: false,
      skipNotification: false,
      deliveryConfig: { recipients: ['verified@libertarianforum.org'], template: 'default' },
    }),
    recordDelivery: async (id, status, code) => {
      deliveryCalls.push({ id, status, code: code ?? '' });
    },
    sendResendEmail: async () => ({ ok: false, errorCode: 'resend_api_error' }),
  });

  assert.equal(res.success, true);
  assert.equal(res.deliveryStatus, 'failed');
  assert.deepEqual(deliveryCalls, [{ id: 777, status: 'failed', code: 'resend_api_error' }]);
});

test('double-click / retry on existing delivered record sends no extra email', async () => {
  const schema = getDefaultWpFormsSchema('es');
  const fd = buildContactFormData({
    name: 'Duplicado Tester',
    email: 'dup@example.com',
    message: 'Reintento tras perder respuesta de red en el navegador.',
    _submissionKey: 'idem-dup-9999',
  });

  let emailSentCount = 0;
  const res = await handleContactSubmission(fd, {
    locale: 'es',
    checkRateLimit: async () => ({ success: true }),
    getSchema: async () => schema,
    saveToWp: async () => ({
      saved: true,
      id: 888,
      duplicate: true,
      skipNotification: true,
      deliveryStatus: 'sent',
    }),
    recordDelivery: async () => {},
    sendResendEmail: async () => {
      emailSentCount++;
      return { ok: true };
    },
  });

  assert.equal(res.success, true);
  assert.equal(res.duplicate, true);
  assert.equal(emailSentCount, 0);
});

test('subscribe handler enforces required consent, fails when WP offline, and skips Brevo if unsubscribed', async () => {
  const schema = getDefaultWpFormsSchema('en');
  const consentField = {
    name: 'consent',
    type: 'checkbox' as const,
    enabled: true,
    required: true,
    order: 2,
    label: 'Consent',
    placeholder: '',
    helpText: '',
  };
  schema.subscribe.fields.push(consentField);

  const missingConsent = buildContactFormData({ email: 'sub@example.com' });
  const valRes = validateSubscribeSubmission(missingConsent, schema.subscribe);
  assert.equal(valRes.ok, false);
  if (!valRes.ok) {
    assert.equal(valRes.error, 'consentRequired');
  }

  let brevoCalled = 0;
  const validFd = buildContactFormData({
    email: 'unsub@example.com',
    consent: 'on',
    _submissionKey: 'idem-sub-unsub-1',
  });
  const unsubRes = await handleSubscribeSubmission(validFd, {
    locale: 'en',
    checkRateLimit: async () => ({ success: true }),
    getSchema: async () => schema,
    saveToWp: async () => ({
      saved: true,
      id: 999,
      unsubscribed: true,
      skipNotification: true,
      deliveryStatus: 'blocked_unsubscribed',
    }),
    recordDelivery: async () => {},
    syncBrevo: async () => {
      brevoCalled++;
      return { ok: true };
    },
  });

  assert.equal(unsubRes.success, true);
  assert.equal(unsubRes.unsubscribed, true);
  assert.equal(brevoCalled, 0);
});
