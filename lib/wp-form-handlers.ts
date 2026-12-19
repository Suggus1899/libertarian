import { Resend } from 'resend';
import {
  recordFormDeliveryStatus,
  saveContactToWp,
  saveSubscriberToWp,
  type WpFormSaveResult,
  type WpLocale,
} from './wordpress';
import {
  extractContactValues,
  extractSubscribeValues,
  getWpFormSchema,
  validateContactSubmission,
  validateSubscribeSubmission,
  type ContactFormValues,
  type SubscribeFormValues,
  type WpFormErrorKey,
  type WpFormsSchema,
} from './wp-forms';

export interface ContactActionState {
  success: boolean;
  error?: WpFormErrorKey | string;
  fieldErrors?: Record<string, string>;
  values?: ContactFormValues;
  deliveryStatus?: string;
  duplicate?: boolean;
}

export interface SubscribeActionState {
  success: boolean;
  error?: WpFormErrorKey | string;
  fieldErrors?: Record<string, string>;
  values?: SubscribeFormValues;
  deliveryStatus?: string;
  duplicate?: boolean;
  unsubscribed?: boolean;
}

function mapWpErrorCode(code?: string): WpFormErrorKey {
  switch (code) {
    case 'unknown_field':
      return 'unknownField';
    case 'invalid_option':
      return 'invalidOption';
    case 'consent_required':
      return 'consentRequired';
    case 'invalid_email':
      return 'invalidEmail';
    case 'invalid_payload':
      return 'invalidInput';
    default:
      return 'sendFailed';
  }
}

export interface ContactHandlerDeps {
  locale: WpLocale;
  checkRateLimit: () => Promise<{ success: boolean }>;
  getSchema: (locale: WpLocale) => Promise<WpFormsSchema>;
  saveToWp: typeof saveContactToWp;
  recordDelivery: typeof recordFormDeliveryStatus;
  sendResendEmail?: (input: {
    to: string[];
    subject: string;
    text: string;
  }) => Promise<{ ok: boolean; errorCode?: string }>;
}

export async function defaultSendResendEmail(input: {
  to: string[];
  subject: string;
  text: string;
}): Promise<{ ok: boolean; errorCode?: string }> {
  const apiKey = process.env.RESEND_API_KEY?.trim();
  const from = process.env.CONTACT_FROM_EMAIL?.trim();
  if (!apiKey || !from || input.to.length === 0) {
    return { ok: false, errorCode: 'missing_provider_config' };
  }
  try {
    const resend = new Resend(apiKey);
    const result = await resend.emails.send({
      from,
      to: input.to,
      subject: input.subject,
      text: input.text,
    });
    if ((result as { error?: unknown })?.error) {
      return { ok: false, errorCode: 'resend_api_error' };
    }
    return { ok: true };
  } catch {
    return { ok: false, errorCode: 'resend_network_error' };
  }
}

export async function handleContactSubmission(
  formData: FormData,
  deps: ContactHandlerDeps,
): Promise<ContactActionState> {
  const values = extractContactValues(formData);
  const { success: allowed } = await deps.checkRateLimit();
  if (!allowed) {
    return { success: false, error: 'rateLimited', values };
  }

  const schema = await deps.getSchema(deps.locale);
  const validation = validateContactSubmission(formData, schema.contact);
  if (!validation.ok) {
    return {
      success: false,
      error: validation.error,
      fieldErrors: validation.fieldErrors,
      values: validation.values,
    };
  }

  const data = validation.data;
  const wpResult: WpFormSaveResult = await deps
    .saveToWp({
      name: data.name,
      email: data.email,
      org: data.org,
      country: data.country,
      service: data.service,
      message: data.message,
      locale: deps.locale,
      consent: data.consent,
      formVersion: validation.formVersion || schema.version,
      idempotencyKey: validation.submissionKey || undefined,
    })
    .catch(() => ({ saved: false, errorCode: 'network_error' }));

  if (!wpResult.saved || !wpResult.id) {
    console.error('[contact] WordPress save failed:', wpResult.errorCode || 'unknown');
    return {
      success: false,
      error: mapWpErrorCode(wpResult.errorCode),
      values: data,
    };
  }

  if (wpResult.skipNotification) {
    return {
      success: true,
      duplicate: Boolean(wpResult.duplicate),
      deliveryStatus: wpResult.deliveryStatus || 'sent',
    };
  }

  const envFallbackTo = process.env.CONTACT_TO_EMAIL?.trim();
  const recipients =
    wpResult.deliveryConfig?.recipients && wpResult.deliveryConfig.recipients.length > 0
      ? wpResult.deliveryConfig.recipients
      : envFallbackTo
        ? [envFallbackTo]
        : [];

  const template = wpResult.deliveryConfig?.template === 'brief' ? 'brief' : 'default';
  const subject =
    template === 'brief'
      ? `[LF] Consulta #${wpResult.id}`
      : `Nuevo contacto desde Libertarian Forum (#${wpResult.id})`;
  const text = [
    `Nombre: ${data.name}`,
    `Email: ${data.email}`,
    `Organización: ${data.org || 'No especificada'}`,
    `País: ${data.country || 'No especificado'}`,
    `Servicio de interés: ${data.service || 'No especificado'}`,
    '',
    'Mensaje:',
    data.message,
  ].join('\n');

  const sender = deps.sendResendEmail ?? defaultSendResendEmail;
  const delivery = await sender({ to: recipients, subject, text });
  const nextStatus = delivery.ok ? 'sent' : 'failed';
  await deps.recordDelivery(wpResult.id, nextStatus, delivery.ok ? '' : (delivery.errorCode || 'send_failed'));

  return {
    success: true,
    duplicate: Boolean(wpResult.duplicate),
    deliveryStatus: nextStatus,
  };
}

export interface SubscribeHandlerDeps {
  locale: WpLocale;
  checkRateLimit: () => Promise<{ success: boolean }>;
  getSchema: (locale: WpLocale) => Promise<WpFormsSchema>;
  saveToWp: typeof saveSubscriberToWp;
  recordDelivery: typeof recordFormDeliveryStatus;
  syncBrevo?: (input: {
    email: string;
    listId: number;
  }) => Promise<{ ok: boolean; errorCode?: string }>;
}

export async function defaultSyncBrevo(input: {
  email: string;
  listId: number;
}): Promise<{ ok: boolean; errorCode?: string }> {
  const apiKey = process.env.BREVO_API_KEY?.trim();
  if (!apiKey) {
    return { ok: false, errorCode: 'missing_provider_config' };
  }
  try {
    const res = await fetch('https://api.brevo.com/v3/contacts', {
      method: 'POST',
      headers: { 'api-key': apiKey, 'Content-Type': 'application/json' },
      body: JSON.stringify({
        email: input.email,
        listIds: [input.listId],
        updateEnabled: true,
      }),
    });
    if (!res.ok) {
      return { ok: false, errorCode: `brevo_http_${res.status}` };
    }
    return { ok: true };
  } catch {
    return { ok: false, errorCode: 'brevo_network_error' };
  }
}

export async function handleSubscribeSubmission(
  formData: FormData,
  deps: SubscribeHandlerDeps,
): Promise<SubscribeActionState> {
  const values = extractSubscribeValues(formData);
  const { success: allowed } = await deps.checkRateLimit();
  if (!allowed) {
    return { success: false, error: 'rateLimited', values };
  }

  const schema = await deps.getSchema(deps.locale);
  const validation = validateSubscribeSubmission(formData, schema.subscribe);
  if (!validation.ok) {
    return {
      success: false,
      error: validation.error,
      fieldErrors: validation.fieldErrors,
      values: validation.values,
    };
  }

  const data = validation.data;
  const wpResult = await deps
    .saveToWp({
      email: data.email,
      locale: deps.locale,
      consent: data.consent,
      formVersion: validation.formVersion || schema.version,
      idempotencyKey: validation.submissionKey || undefined,
    })
    .catch(() => ({ saved: false, errorCode: 'network_error' }) as WpFormSaveResult);

  if (!wpResult.saved || !wpResult.id) {
    console.error('[subscribe] WordPress save failed:', wpResult.errorCode || 'unknown');
    return {
      success: false,
      error: mapWpErrorCode(wpResult.errorCode),
      values: data,
    };
  }

  if (wpResult.skipNotification || wpResult.unsubscribed) {
    return {
      success: true,
      duplicate: Boolean(wpResult.duplicate),
      unsubscribed: Boolean(wpResult.unsubscribed),
      deliveryStatus: wpResult.deliveryStatus || 'sent',
    };
  }

  const listId =
    wpResult.deliveryConfig?.brevoListId ??
    Number.parseInt(process.env.BREVO_LIST_ID ?? '1', 10);
  const syncer = deps.syncBrevo ?? defaultSyncBrevo;
  const delivery = await syncer({ email: data.email, listId: Number.isFinite(listId) ? listId : 1 });
  const nextStatus = delivery.ok ? 'sent' : 'failed';
  await deps.recordDelivery(wpResult.id, nextStatus, delivery.ok ? '' : (delivery.errorCode || 'send_failed'));

  return {
    success: true,
    duplicate: Boolean(wpResult.duplicate),
    deliveryStatus: nextStatus,
  };
}

export async function loadRuntimeFormSchema(locale: WpLocale): Promise<WpFormsSchema> {
  return getWpFormSchema(locale);
}
