'use client';

import { useActionState, useMemo, useState } from 'react';
import { useLocale, useTranslations } from 'next-intl';
import { sendContactMessage } from '@/app/[locale]/actions/contact';
import { getDefaultWpFormsSchema, type ContactFormValues, type WpContactFormSchema } from '@/lib/wp-forms';
import type { ContactActionState } from '@/lib/wp-form-handlers';
import { Button } from './Button';

function makeSubmissionKey(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }
  return `lf_${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;
}

const EMPTY_VALUES: ContactFormValues = {
  name: '',
  org: '',
  email: '',
  country: '',
  service: '',
  message: '',
  consent: false,
};

export function ContactForm({
  formTitle,
  serviceOptions: wpServiceOptions,
  schema: wpSchema,
  formVersion = 1,
}: {
  formTitle?: string;
  serviceOptions?: string[];
  schema?: WpContactFormSchema;
  formVersion?: number;
}) {
  const locale = useLocale();
  const t = useTranslations('contactPage');
  const [submissionKey, setSubmissionKey] = useState<string>(() => makeSubmissionKey());
  const [values, setValues] = useState<ContactFormValues>(EMPTY_VALUES);
  const [state, formAction, pending] = useActionState(
    async (prev: ContactActionState | null, formData: FormData) => {
      const res = await sendContactMessage(prev, formData);
      if (res.success) {
        setValues(EMPTY_VALUES);
        setSubmissionKey(makeSubmissionKey());
      } else if (res.values) {
        setValues(res.values);
      }
      return res;
    },
    null,
  );

  const schema = useMemo(
    () => wpSchema ?? getDefaultWpFormsSchema(locale).contact,
    [wpSchema, locale],
  );

  const serviceOptions =
    wpServiceOptions && wpServiceOptions.length > 0
      ? wpServiceOptions
      : schema.serviceOptions.length > 0
        ? schema.serviceOptions
        : (t.raw('serviceOptions') as string[]);

  const orderedFields = useMemo(
    () => [...schema.fields].filter((f) => f.enabled).sort((a, b) => a.order - b.order),
    [schema.fields],
  );

  const errorText = (key?: string): string => {
    if (!key) return '';
    return schema.errors[key] ?? t(`errors.${key}`);
  };

  return (
    <form
      action={formAction}
      className="border border-gris-brd bg-gris-bg p-6 sm:p-8 lg:p-12"
    >
      <input type="hidden" name="_submissionKey" value={submissionKey} />
      <input type="hidden" name="_formVersion" value={String(formVersion)} />

      <h3 className="mb-7 font-display text-[1.6rem] font-bold text-negro">
        {formTitle ?? schema.formTitle ?? t('formTitle')}
      </h3>

      <div className="grid gap-5 md:grid-cols-2">
        {orderedFields.map((field) => {
          const fieldErr = state?.fieldErrors?.[field.name];
          const errMsg = errorText(fieldErr);
          const helpId = field.helpText ? `contact-${field.name}-help` : undefined;
          const errId = errMsg ? `contact-${field.name}-error` : undefined;
          const describedBy = [helpId, errId].filter(Boolean).join(' ') || undefined;
          const isFullWidth =
            field.type === 'textarea' || field.type === 'select' || field.type === 'checkbox';

          if (field.type === 'checkbox') {
            return (
              <div key={field.name} className="flex flex-col gap-1.5 md:col-span-2">
                <label className="flex items-start gap-3 text-sm text-negro">
                  <input
                    id={field.name}
                    name={field.name}
                    type="checkbox"
                    checked={values.consent}
                    required={field.required}
                    aria-invalid={Boolean(errMsg)}
                    aria-describedby={describedBy}
                    onChange={(e) => setValues((prev) => ({ ...prev, consent: e.target.checked }))}
                    className="mt-1 h-4 w-4 border border-gris-brd accent-negro"
                  />
                  <span>{field.label}</span>
                </label>
                {field.helpText && (
                  <p id={helpId} className="text-xs text-gris-med">
                    {field.helpText}
                  </p>
                )}
                {errMsg && (
                  <p id={errId} role="alert" className="text-xs font-semibold text-red-600">
                    {errMsg}
                  </p>
                )}
              </div>
            );
          }

          if (field.type === 'select') {
            const opts = field.name === 'service' ? serviceOptions : (field.options ?? []);
            return (
              <div key={field.name} className="flex flex-col gap-1.5 md:col-span-2">
                <label
                  htmlFor={field.name}
                  className="font-display text-[0.72rem] font-bold uppercase tracking-[2px] text-negro"
                >
                  {field.label}
                </label>
                <select
                  id={field.name}
                  name={field.name}
                  required={field.required}
                  value={values.service}
                  aria-invalid={Boolean(errMsg)}
                  aria-describedby={describedBy}
                  onChange={(e) => setValues((prev) => ({ ...prev, service: e.target.value }))}
                  className="border border-gris-brd bg-blanco px-4 py-3 font-sans text-[0.95rem] text-negro outline-none transition focus:border-negro"
                >
                  <option value="">{field.placeholder || t('fields.service.placeholder')}</option>
                  {opts.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
                {field.helpText && (
                  <p id={helpId} className="text-xs text-gris-med">
                    {field.helpText}
                  </p>
                )}
                {errMsg && (
                  <p id={errId} role="alert" className="text-xs font-semibold text-red-600">
                    {errMsg}
                  </p>
                )}
              </div>
            );
          }

          if (field.type === 'textarea') {
            return (
              <div key={field.name} className="flex flex-col gap-1.5 md:col-span-2">
                <label
                  htmlFor={field.name}
                  className="font-display text-[0.72rem] font-bold uppercase tracking-[2px] text-negro"
                >
                  {field.label}
                </label>
                <textarea
                  id={field.name}
                  name={field.name}
                  required={field.required}
                  rows={5}
                  value={values.message}
                  placeholder={field.placeholder}
                  aria-invalid={Boolean(errMsg)}
                  aria-describedby={describedBy}
                  onChange={(e) => setValues((prev) => ({ ...prev, message: e.target.value }))}
                  className="min-h-[120px] resize-y border border-gris-brd bg-blanco px-4 py-3 font-sans text-[0.95rem] text-negro outline-none transition focus:border-negro"
                />
                {field.helpText && (
                  <p id={helpId} className="text-xs text-gris-med">
                    {field.helpText}
                  </p>
                )}
                {errMsg && (
                  <p id={errId} role="alert" className="text-xs font-semibold text-red-600">
                    {errMsg}
                  </p>
                )}
              </div>
            );
          }

          const key = field.name as 'name' | 'org' | 'email' | 'country';
          return (
            <div key={field.name} className={isFullWidth ? 'flex flex-col gap-1.5 md:col-span-2' : 'flex flex-col gap-1.5'}>
              <label
                htmlFor={field.name}
                className="font-display text-[0.72rem] font-bold uppercase tracking-[2px] text-negro"
              >
                {field.label}
              </label>
              <input
                id={field.name}
                name={field.name}
                type={field.type}
                required={field.required}
                value={values[key] ?? ''}
                placeholder={field.placeholder}
                aria-invalid={Boolean(errMsg)}
                aria-describedby={describedBy}
                onChange={(e) => setValues((prev) => ({ ...prev, [key]: e.target.value }))}
                className="border border-gris-brd bg-blanco px-4 py-3 font-sans text-[0.95rem] text-negro outline-none transition focus:border-negro"
              />
              {field.helpText && (
                <p id={helpId} className="text-xs text-gris-med">
                  {field.helpText}
                </p>
              )}
              {errMsg && (
                <p id={errId} role="alert" className="text-xs font-semibold text-red-600">
                  {errMsg}
                </p>
              )}
            </div>
          );
        })}
      </div>

      <div className="mt-6">
        <Button type="submit" variant="primary" className="w-full sm:w-auto" disabled={pending}>
          {pending ? schema.sendingLabel : schema.submitLabel}
        </Button>
      </div>

      {state?.success && (
        <p
          className="mt-6 border border-dorado bg-dorado-p p-5 text-sm text-negro"
          aria-live="polite"
        >
          {schema.successMessage || t('success')}
        </p>
      )}
      {state?.error && (
        <p role="alert" className="mt-6 text-sm font-semibold text-red-600" aria-live="assertive">
          {errorText(state.error)}
        </p>
      )}
    </form>
  );
}
