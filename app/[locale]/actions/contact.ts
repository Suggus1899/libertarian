'use server';

import { getLocale } from 'next-intl/server';
import { checkRateLimit } from '@/lib/ratelimit';
import { recordFormDeliveryStatus, saveContactToWp } from '@/lib/wordpress';
import { getWpFormSchema } from '@/lib/wp-forms';
import {
  handleContactSubmission,
  type ContactActionState,
} from '@/lib/wp-form-handlers';

export async function sendContactMessage(
  _prevState: ContactActionState | null,
  formData: FormData,
): Promise<ContactActionState> {
  const rawLocale = await getLocale().catch(() => 'es');
  const locale = rawLocale === 'en' ? 'en' : 'es';

  return handleContactSubmission(formData, {
    locale,
    checkRateLimit: () => checkRateLimit('contact', 3, 3600),
    getSchema: (loc) => getWpFormSchema(loc),
    saveToWp: saveContactToWp,
    recordDelivery: recordFormDeliveryStatus,
  });
}
