import { z } from 'zod';
import { isWordPressConfigured, type WpLocale } from './wordpress';

export interface WpFormFieldConfig {
  name: string;
  type: 'text' | 'email' | 'select' | 'textarea' | 'checkbox';
  enabled: boolean;
  required: boolean;
  order: number;
  label: string;
  placeholder: string;
  helpText: string;
  options?: string[];
}

export type WpFormErrorKey =
  | 'nameRequired'
  | 'invalidEmail'
  | 'messageTooShort'
  | 'invalidInput'
  | 'sendFailed'
  | 'rateLimited'
  | 'consentRequired'
  | 'requiredField'
  | 'invalidOption'
  | 'unknownField';

export interface WpContactFormSchema {
  formTitle: string;
  submitLabel: string;
  sendingLabel: string;
  successMessage: string;
  errors: Record<string, string>;
  fields: WpFormFieldConfig[];
  serviceOptions: string[];
}

export interface WpSubscribeFormSchema {
  label: string;
  placeholder: string;
  submitLabel: string;
  sendingLabel: string;
  successMessage: string;
  errors: Record<string, string>;
  fields: WpFormFieldConfig[];
}

export interface WpFormsSchema {
  version: number;
  locale: WpLocale;
  contact: WpContactFormSchema;
  subscribe: WpSubscribeFormSchema;
}

export interface ContactFormValues {
  name: string;
  org: string;
  email: string;
  country: string;
  service: string;
  message: string;
  consent: boolean;
}

export interface SubscribeFormValues {
  email: string;
  consent: boolean;
}

const DEFAULT_FORMS: Record<WpLocale, WpFormsSchema> = {
  es: {
    version: 1,
    locale: 'es',
    contact: {
      formTitle: 'Envíanos un mensaje',
      submitLabel: 'Enviar mensaje →',
      sendingLabel: 'Enviando...',
      successMessage: '✓ Mensaje recibido. Te responderemos a la brevedad.',
      errors: {
        nameRequired: 'El nombre es obligatorio.',
        invalidEmail: 'El correo electrónico no es válido.',
        messageTooShort: 'El mensaje debe tener al menos 10 caracteres.',
        invalidInput: 'Revisa los datos del formulario.',
        sendFailed: 'No se pudo enviar el mensaje. Intenta de nuevo más tarde.',
        rateLimited: 'Demasiados intentos. Esperá una hora y volvé a probar.',
        consentRequired: 'Debes aceptar el consentimiento antes de enviar.',
        requiredField: 'Este campo es obligatorio.',
        invalidOption: 'Selecciona una opción válida.',
        unknownField: 'Se recibió un campo no permitido.',
      },
      serviceOptions: [
        'Tesis Programática',
        'Marketing Político',
        'Consultoría Estratégica',
        'Investigación & Análisis',
        'Formación & Capacitación',
        'Otro',
      ],
      fields: [
        { name: 'name', type: 'text', enabled: true, required: true, order: 1, label: 'Nombre completo *', placeholder: 'Tu nombre', helpText: '' },
        { name: 'org', type: 'text', enabled: true, required: false, order: 2, label: 'Organización', placeholder: 'Partido, movimiento u org.', helpText: '' },
        { name: 'email', type: 'email', enabled: true, required: true, order: 3, label: 'Correo electrónico *', placeholder: 'correo@ejemplo.com', helpText: '' },
        { name: 'country', type: 'text', enabled: true, required: false, order: 4, label: 'País', placeholder: 'Tu país', helpText: '' },
        {
          name: 'service',
          type: 'select',
          enabled: true,
          required: false,
          order: 5,
          label: 'Servicio de interés',
          placeholder: 'Selecciona una opción',
          helpText: '',
          options: [
            'Tesis Programática',
            'Marketing Político',
            'Consultoría Estratégica',
            'Investigación & Análisis',
            'Formación & Capacitación',
            'Otro',
          ],
        },
        { name: 'message', type: 'textarea', enabled: true, required: true, order: 6, label: 'Mensaje *', placeholder: 'Cuéntanos sobre tu proyecto o consulta...', helpText: '' },
      ],
    },
    subscribe: {
      label: 'Correo electrónico',
      placeholder: 'tu@correo.com',
      submitLabel: 'Suscribirme →',
      sendingLabel: '...',
      successMessage: '✓ Suscripción confirmada. Gracias por sumarte.',
      errors: {
        invalidEmail: 'Ingresa un correo electrónico válido.',
        rateLimited: 'Demasiados intentos. Intenta más tarde.',
        consentRequired: 'Debes confirmar tu consentimiento para suscribirte.',
        sendFailed: 'No se pudo completar la suscripción. Intenta más tarde.',
        invalidInput: 'Revisa el correo ingresado.',
        unknownField: 'Se recibió un campo no permitido.',
      },
      fields: [
        { name: 'email', type: 'email', enabled: true, required: true, order: 1, label: 'Correo electrónico', placeholder: 'tu@correo.com', helpText: '' },
      ],
    },
  },
  en: {
    version: 1,
    locale: 'en',
    contact: {
      formTitle: 'Send us a message',
      submitLabel: 'Send message →',
      sendingLabel: 'Sending...',
      successMessage: '✓ Message received. We will reply shortly.',
      errors: {
        nameRequired: 'Name is required.',
        invalidEmail: 'Invalid email address.',
        messageTooShort: 'Message must be at least 10 characters.',
        invalidInput: 'Please check the form fields.',
        sendFailed: 'Could not send the message. Please try again later.',
        rateLimited: 'Too many attempts. Please wait an hour and try again.',
        consentRequired: 'You must accept the consent notice before sending.',
        requiredField: 'This field is required.',
        invalidOption: 'Please select a valid option.',
        unknownField: 'An unsupported field was submitted.',
      },
      serviceOptions: [
        'Policy Platform',
        'Political Marketing',
        'Strategic Consulting',
        'Research & Analysis',
        'Training & Development',
        'Other',
      ],
      fields: [
        { name: 'name', type: 'text', enabled: true, required: true, order: 1, label: 'Full name *', placeholder: 'Your name', helpText: '' },
        { name: 'org', type: 'text', enabled: true, required: false, order: 2, label: 'Organization', placeholder: 'Party, movement or org', helpText: '' },
        { name: 'email', type: 'email', enabled: true, required: true, order: 3, label: 'Email *', placeholder: 'you@example.com', helpText: '' },
        { name: 'country', type: 'text', enabled: true, required: false, order: 4, label: 'Country', placeholder: 'Your country', helpText: '' },
        {
          name: 'service',
          type: 'select',
          enabled: true,
          required: false,
          order: 5,
          label: 'Service of interest',
          placeholder: 'Select an option',
          helpText: '',
          options: [
            'Policy Platform',
            'Political Marketing',
            'Strategic Consulting',
            'Research & Analysis',
            'Training & Development',
            'Other',
          ],
        },
        { name: 'message', type: 'textarea', enabled: true, required: true, order: 6, label: 'Message *', placeholder: 'Tell us about your project or inquiry...', helpText: '' },
      ],
    },
    subscribe: {
      label: 'Email address',
      placeholder: 'you@example.com',
      submitLabel: 'Subscribe →',
      sendingLabel: '...',
      successMessage: '✓ Subscription confirmed. Thank you for joining.',
      errors: {
        invalidEmail: 'Please enter a valid email address.',
        rateLimited: 'Too many attempts. Please try again later.',
        consentRequired: 'You must confirm consent to subscribe.',
        sendFailed: 'Could not complete your subscription. Please try again later.',
        invalidInput: 'Please review your email address.',
        unknownField: 'An unsupported field was submitted.',
      },
      fields: [
        { name: 'email', type: 'email', enabled: true, required: true, order: 1, label: 'Email address', placeholder: 'you@example.com', helpText: '' },
      ],
    },
  },
};

export function getDefaultWpFormsSchema(locale: string): WpFormsSchema {
  return structuredClone(DEFAULT_FORMS[locale === 'en' ? 'en' : 'es']);
}

const FieldConfigSchema = z.object({
  name: z.string().min(1),
  type: z.enum(['text', 'email', 'select', 'textarea', 'checkbox']),
  enabled: z.boolean(),
  required: z.boolean(),
  order: z.number(),
  label: z.string(),
  placeholder: z.string(),
  helpText: z.string(),
  options: z.array(z.string()).optional(),
});

const FormsSchemaPayloadValidator = z.object({
  version: z.number().int().min(1),
  locale: z.enum(['es', 'en']),
  contact: z.object({
    formTitle: z.string(),
    submitLabel: z.string(),
    sendingLabel: z.string(),
    successMessage: z.string(),
    errors: z.record(z.string(), z.string()),
    fields: z.array(FieldConfigSchema).min(1),
    serviceOptions: z.array(z.string()),
  }),
  subscribe: z.object({
    label: z.string(),
    placeholder: z.string(),
    submitLabel: z.string(),
    sendingLabel: z.string(),
    successMessage: z.string(),
    errors: z.record(z.string(), z.string()),
    fields: z.array(FieldConfigSchema).min(1),
  }),
});

export async function getWpFormSchema(
  locale: string,
  options: { preview?: boolean } = {},
): Promise<WpFormsSchema> {
  const safeLocale: WpLocale = locale === 'en' ? 'en' : 'es';
  const fallback = getDefaultWpFormsSchema(safeLocale);
  const restUrl = process.env.WP_REST_URL?.trim().replace(/\/$/, '');
  if (!restUrl || !isWordPressConfigured()) {
    return fallback;
  }

  const headers: Record<string, string> = {};
  const secret = process.env.WP_API_SECRET?.trim();
  if (options.preview && secret) {
    headers['X-LF-Secret'] = secret;
  }

  const url = `${restUrl}/lf/v1/form-schema?locale=${safeLocale}${options.preview ? '&preview=1' : ''}`;
  try {
    const res = await fetch(url, {
      headers,
      ...(options.preview
        ? { cache: 'no-store' as const }
        : { next: { revalidate: 120, tags: ['wp-form-schema', 'wp-site-settings'] } }),
    });
    if (!res.ok) return fallback;
    const raw = await res.json();
    const parsed = FormsSchemaPayloadValidator.safeParse(raw);
    return parsed.success ? parsed.data : fallback;
  } catch {
    return fallback;
  }
}

function getFormString(formData: FormData, key: string): string {
  const val = formData.get(key);
  return typeof val === 'string' ? val.trim() : '';
}

function getFormCheckbox(formData: FormData, key: string): boolean {
  const val = formData.get(key);
  return val === 'on' || val === 'true' || val === '1';
}

export function extractContactValues(formData: FormData): ContactFormValues {
  return {
    name: getFormString(formData, 'name'),
    org: getFormString(formData, 'org'),
    email: getFormString(formData, 'email'),
    country: getFormString(formData, 'country'),
    service: getFormString(formData, 'service'),
    message: getFormString(formData, 'message'),
    consent: getFormCheckbox(formData, 'consent'),
  };
}

export function extractSubscribeValues(formData: FormData): SubscribeFormValues {
  return {
    email: getFormString(formData, 'email'),
    consent: getFormCheckbox(formData, 'consent'),
  };
}

const META_FORM_KEYS = new Set(['_submissionKey', '_formVersion']);

function findDisallowedFormKeys(formData: FormData, activeFieldNames: Set<string>): string[] {
  const bad: string[] = [];
  for (const [key, val] of formData.entries()) {
    if (key.startsWith('$ACTION_') || META_FORM_KEYS.has(key)) continue;
    if (!activeFieldNames.has(key) && String(val).trim() !== '') {
      bad.push(key);
    }
  }
  return bad;
}

const emailCheck = z.string().email();

export function validateContactSubmission(
  formData: FormData,
  schema: WpContactFormSchema,
):
  | { ok: true; data: ContactFormValues; submissionKey: string; formVersion: number }
  | { ok: false; error: WpFormErrorKey; fieldErrors: Record<string, string>; values: ContactFormValues } {
  const values = extractContactValues(formData);
  const activeMap = new Map(schema.fields.filter((f) => f.enabled).map((f) => [f.name, f]));
  const fieldErrors: Record<string, string> = {};

  const disallowed = findDisallowedFormKeys(formData, new Set(activeMap.keys()));
  if (disallowed.length > 0) {
    fieldErrors[disallowed[0]] = 'unknownField';
    return { ok: false, error: 'unknownField', fieldErrors, values };
  }

  if (values.name.length < 2) {
    fieldErrors.name = 'nameRequired';
  }
  if (!emailCheck.safeParse(values.email).success) {
    fieldErrors.email = 'invalidEmail';
  }
  if (values.message.length < 10) {
    fieldErrors.message = 'messageTooShort';
  }

  for (const key of ['org', 'country', 'service'] as const) {
    const cfg = activeMap.get(key);
    if (cfg?.required && values[key] === '') {
      fieldErrors[key] = 'requiredField';
    }
  }

  if (values.service !== '') {
    const serviceCfg = activeMap.get('service');
    const allowedOptions = serviceCfg?.options ?? schema.serviceOptions;
    if (!allowedOptions.includes(values.service)) {
      fieldErrors.service = 'invalidOption';
    }
  }

  const consentCfg = activeMap.get('consent');
  if (consentCfg?.required && !values.consent) {
    fieldErrors.consent = 'consentRequired';
  }

  const firstError = Object.values(fieldErrors)[0] as WpFormErrorKey | undefined;
  if (firstError) {
    return { ok: false, error: firstError, fieldErrors, values };
  }

  const rawKey = getFormString(formData, '_submissionKey').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 80);
  const versionRaw = Number.parseInt(getFormString(formData, '_formVersion'), 10);
  return {
    ok: true,
    data: values,
    submissionKey: rawKey.length >= 8 ? rawKey : '',
    formVersion: Number.isFinite(versionRaw) && versionRaw >= 1 ? versionRaw : 1,
  };
}

export function validateSubscribeSubmission(
  formData: FormData,
  schema: WpSubscribeFormSchema,
):
  | { ok: true; data: SubscribeFormValues; submissionKey: string; formVersion: number }
  | { ok: false; error: WpFormErrorKey; fieldErrors: Record<string, string>; values: SubscribeFormValues } {
  const values = extractSubscribeValues(formData);
  const activeMap = new Map(schema.fields.filter((f) => f.enabled).map((f) => [f.name, f]));
  const fieldErrors: Record<string, string> = {};

  const disallowed = findDisallowedFormKeys(formData, new Set(activeMap.keys()));
  if (disallowed.length > 0) {
    fieldErrors[disallowed[0]] = 'unknownField';
    return { ok: false, error: 'unknownField', fieldErrors, values };
  }

  if (!emailCheck.safeParse(values.email).success) {
    fieldErrors.email = 'invalidEmail';
  }
  const consentCfg = activeMap.get('consent');
  if (consentCfg?.required && !values.consent) {
    fieldErrors.consent = 'consentRequired';
  }

  const firstError = Object.values(fieldErrors)[0] as WpFormErrorKey | undefined;
  if (firstError) {
    return { ok: false, error: firstError, fieldErrors, values };
  }

  const rawKey = getFormString(formData, '_submissionKey').replace(/[^a-zA-Z0-9_-]/g, '').slice(0, 80);
  const versionRaw = Number.parseInt(getFormString(formData, '_formVersion'), 10);
  return {
    ok: true,
    data: values,
    submissionKey: rawKey.length >= 8 ? rawKey : '',
    formVersion: Number.isFinite(versionRaw) && versionRaw >= 1 ? versionRaw : 1,
  };
}
