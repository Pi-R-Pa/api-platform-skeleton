import { test, expect, type APIRequestContext } from '@playwright/test';

const MAILPIT_BASE_URL = process.env.MAILPIT_BASE_URL ?? 'http://localhost:8025';
const VERIFICATION_SUBJECT = 'Verify your account';

type MailpitAddress = {
  Address?: string;
};

type MailpitMessage = {
  ID?: string;
  Subject?: string;
  To?: MailpitAddress[];
};

function extractVerificationLink(source: string): string | null {
  const match = source.match(/https?:\/\/[^\s"'<>]+\/auth\/verify-email\?token=[^\s"'<>]+/i);
  if (!match) {
    return null;
  }

  return match[0].replace(/&amp;/g, '&');
}

async function waitForVerificationLink(
  request: APIRequestContext,
  email: string,
  timeoutMs = 60_000,
): Promise<string> {
  const deadline = Date.now() + timeoutMs;

  while (Date.now() < deadline) {
    const listResponse = await request.get(`${MAILPIT_BASE_URL}/api/v1/messages`);
    if (listResponse.ok()) {
      const payload = (await listResponse.json()) as { messages?: MailpitMessage[] };
      const messages = payload.messages ?? [];

      const candidate = messages.find((message) => {
        const subjectMatches = message.Subject?.includes(VERIFICATION_SUBJECT) ?? false;
        const recipientMatches = message.To?.some(
          (recipient) => recipient.Address?.toLowerCase() === email.toLowerCase(),
        ) ?? false;

        return subjectMatches && recipientMatches;
      });

      if (candidate?.ID) {
        const messageResponse = await request.get(`${MAILPIT_BASE_URL}/api/v1/message/${candidate.ID}`);
        if (messageResponse.ok()) {
          const rawMessage = await messageResponse.text();
          const verificationLink = extractVerificationLink(rawMessage);

          if (verificationLink) {
            return verificationLink;
          }
        }
      }
    }

    await new Promise((resolve) => setTimeout(resolve, 1_000));
  }

  throw new Error(`No verification email found for ${email} within ${timeoutMs}ms.`);
}

test('user can register, verify email from Mailpit, and sign in', async ({ page, request }) => {
  const uniqueSuffix = `${Date.now()}-${Math.floor(Math.random() * 100_000)}`;
  const email = `e2e.user.${uniqueSuffix}@example.test`;
  const password = 'StrongPassw0rd!';

  await page.goto('/auth/register');

  await expect(page.getByRole('heading', { name: 'Create your account' })).toBeVisible();
  await page.getByLabel('Email').fill(email);
  await page.getByLabel(/^Password/i).fill(password);
  await page.getByLabel(/Confirm Password/i).fill(password);
  await page.getByRole('button', { name: 'Sign Up' }).click();

  await expect(page.getByText('Registration successful! Please check your email to verify your account.')).toBeVisible();

  await expect(page.getByText('Failed to fetch')).toHaveCount(0);

  const verificationLink = await waitForVerificationLink(request, email);
  const verificationUrl = new URL(verificationLink);
  const verificationToken = verificationUrl.searchParams.get('token');

  if (!verificationToken) {
    throw new Error('Verification token not found in email link.');
  }

  await page.goto(`/auth/verify-email?token=${encodeURIComponent(verificationToken)}`);
  await expect(page.getByRole('heading', { name: 'Email Verification' })).toBeVisible();
  await expect(page.getByText('Email verified successfully. You can now log in.')).toBeVisible();

  await page.getByRole('link', { name: 'Sign in' }).click();
  await expect(page).toHaveURL(/\/auth\/login$/);

  await page.getByLabel('Email').fill(email);
  await page.getByLabel(/^Password/i).fill(password);
  await page.getByRole('button', { name: 'Sign In' }).click();

  await expect(page).toHaveURL(/\/$/);
  await expect(page.getByRole('heading', { name: 'API Platform Skeleton' })).toBeVisible();
});