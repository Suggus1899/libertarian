'use client';

import { useActionState, useMemo, useState } from 'react';
import { useLocale, useTranslations } from 'next-intl';
import { subscribeNewsletter } from '@/app/[locale]/actions/subscribe';
import { getDefaultWpFormsSchema, type SubscribeFormValues, type WpSubscribeFormSchema } from '@/lib/wp-forms';
import type { SubscribeActionState } from '@/lib/wp-form-handlers';
import { Button } from './Button';

function makeSubmissionKey(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }
  return `lf_sub_${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;
}

const EMPTY_SUB: SubscribeFormValues = { email: '', consent: false };

export function SubscribeForm({
  schema: wpSchema,
  formVersion = 1,
}: {
  schema?: WpSubscribeFormSchema;
  formVersion?: number;
}) {
  const locale = useLocale();
  const t = useTranslations('subscribePage');
  const [submissionKey, setSubmissionKey] = useState<string>(() => makeSubmissionKey());
  const [values, setValues] = useState<SubscribeFormValues>(EMPTY_SUB);
  const [state, formAction, pending] = useActionState(
    async (prev: SubscribeActionState | null, formData: FormData) => {
      const res = await subscribeNewsletter(prev, formData);
      if (res.success) {
        setValues(EMPTY_SUB);
        setSubmissionKey(makeSubmissionKey());
      } else if (res.values) {
        setValues(res.values);
      }
      return res;
    },
    null,
  );

  const schema = useMemo(
    () => wpSchema ?? getDefaultWpFormsSchema(locale).subscribe,
    [wpSchema, locale],
  );

  const consentField = schema.fields.find((f) => f.name === 'consent' && f.enabled);
  const emailField = schema.fields.find((f) => f.name === 'email');
  const emailErrKey = state?.fieldErrors?.email;
  const consentErrKey = state?.fieldErrors?.consent;

  const errorText = (key?: string): string => {
    if (!key) return '';
    return schema.errors[key] ?? t(`errors.${key}`);
  };

  return (
    <form action={formAction} className="mx-auto mt-10 flex max-w-md flex-col gap-4">
      <input type="hidden" name="_submissionKey" value={submissionKey} />
      <input type="hidden" name="_formVersion" value={String(formVersion)} />

      <div className="flex flex-col gap-4 sm:flex-row">
        <label htmlFor="subscribe-email" className="sr-only">
          {emailField?.label || schema.label || t('label')}
        </label>
        <input
          id="subscribe-email"
          name="email"
          type="email"
          required
          value={values.email}
          placeholder={emailField?.placeholder || schema.placeholder || t('placeholder')}
          aria-invalid={Boolean(emailErrKey)}
          aria-describedby={emailErrKey ? 'subscribe-email-error' : undefined}
          onChange={(e) => setValues((prev) => ({ ...prev, email: e.target.value }))}
          className="flex-1 border border-gris-brd bg-blanco px-4 py-3 text-sm text-negro outline-none transition focus:border-negro"
        />
        <Button type="submit" variant="primary" className="whitespace-nowrap" disabled={pending}>
          {pending ? schema.sendingLabel : (schema.submitLabel || t('submit'))}
        </Button>
      </div>

      {consentField && (
        <label className="flex items-start gap-2 text-left text-xs text-gris-med">
          <input
            id="subscribe-consent"
            name="consent"
            type="checkbox"
            checked={values.consent}
            required={consentField.required}
            aria-invalid={Boolean(consentErrKey)}
            onChange={(e) => setValues((prev) => ({ ...prev, consent: e.target.checked }))}
            className="mt-0.5 h-4 w-4 border border-gris-brd accent-negro"
          />
          <span>{consentField.label}</span>
        </label>
      )}

      {state?.success && (
        <p className="w-full text-center text-sm font-semibold text-dorado" aria-live="polite">
          {schema.successMessage || t('success')}
        </p>
      )}
      {state?.error && (
        <p
          id={emailErrKey ? 'subscribe-email-error' : undefined}
          role="alert"
          className="w-full text-center text-sm font-semibold text-red-600"
          aria-live="assertive"
        >
          {errorText(state.error)}
        </p>
      )}
    </form>
  );
}
