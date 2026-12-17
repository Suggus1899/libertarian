'use server';

import { getLocale } from 'next-intl/server';
import { Resend } from 'resend';
import { z } from 'zod';
import { checkRateLimit } from '@/lib/ratelimit';
import { saveContactToWp } from '@/lib/wordpress';

const schema = z.object({
  name: z.string().min(2, 'nameRequired'),
  email: z.string().email('invalidEmail'),
  org: z.string().optional(),
  country: z.string().optional(),
  service: z.string().optional(),
  message: z.string().min(10, 'messageTooShort'),
});

export async function sendContactMessage(
  _prevState: unknown,
  formData: FormData,
) {
  const { success: allowed } = await checkRateLimit('contact', 3, 3600);
  if (!allowed) {
    return { success: false, error: 'rateLimited' };
  }

  const parsed = schema.safeParse({
    name: formData.get('name'),
    email: formData.get('email'),
    org: formData.get('org'),
    country: formData.get('country'),
    service: formData.get('service'),
    message: formData.get('message'),
  });

  if (!parsed.success) {
    const first = parsed.error.issues[0]?.message ?? 'invalidInput';
    return { success: false, error: first };
  }

  const data = parsed.data;
  const locale = await getLocale().catch(() => 'es');

  let savedInWp = false;
  try {
    const wpResult = await saveContactToWp({ ...data, locale });
    savedInWp = wpResult.saved;
  } catch (err) {
    console.error('[contact] Failed to persist in WordPress:', err);
  }

  const apiKey = process.env.RESEND_API_KEY;
  const from = process.env.CONTACT_FROM_EMAIL;
  const to = process.env.CONTACT_TO_EMAIL;

  if (apiKey && from && to) {
    try {
      const resend = new Resend(apiKey);
      await resend.emails.send({
        from,
        to,
        subject: `Nuevo contacto desde Libertarian Forum: ${data.name}`,
        text: [
          `Nombre: ${data.name}`,
          `Email: ${data.email}`,
          `Organización: ${data.org || 'No especificada'}`,
          `País: ${data.country || 'No especificado'}`,
          `Servicio de interés: ${data.service || 'No especificado'}`,
          '',
          'Mensaje:',
          data.message,
        ].join('\n'),
      });
    } catch {
      if (!savedInWp) {
        return { success: false, error: 'sendFailed' };
      }
    }
  } else if (!savedInWp) {
    // Fallback for local development when neither Resend nor WP is configured.
    console.log('[contact] Missing email & WP config. Data:', data);
  }

  return { success: true };
}
