'use server';

import { getLocale } from 'next-intl/server';
import { checkRateLimit } from '@/lib/ratelimit';
import { recordFormDeliveryStatus, saveSubscriberToWp } from '@/lib/wordpress';
import { getWpFormSchema } from '@/lib/wp-forms';
import {
  handleSubscribeSubmission,
  type SubscribeActionState,
} from '@/lib/wp-form-handlers';

export async function subscribeNewsletter(
  _prevState: SubscribeActionState | null,
  formData: FormData,
): Promise<SubscribeActionState> {
  const rawLocale = await getLocale().catch(() => 'es');
  const locale = rawLocale === 'en' ? 'en' : 'es';

  return handleSubscribeSubmission(formData, {
    locale,
    checkRateLimit: () => checkRateLimit('subscribe', 5, 3600),
    getSchema: (loc) => getWpFormSchema(loc),
    saveToWp: saveSubscriberToWp,
    recordDelivery: recordFormDeliveryStatus,
  });
}
