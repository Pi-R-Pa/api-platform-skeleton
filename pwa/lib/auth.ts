import { apiFetch } from './api';

interface AuthTokens {
  token: string;
  refreshToken?: string;
}

interface RegisterResponse {
  uuid: string;
  email: string;
  message: string;
}

interface MeResponse {
  uuid: string;
  email: string;
  emailVerified: boolean;
  googleLinked: string | null;
  microsoftLinked: string | null;
}

export async function register(email: string, password: string): Promise<RegisterResponse> {
  return apiFetch<RegisterResponse>('/auth/register', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });
}

export async function login(email: string, password: string): Promise<AuthTokens> {
  return apiFetch<AuthTokens>('/auth/token', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify({ email, password }),
  });
}

export async function refreshToken(refreshTokenValue: string): Promise<AuthTokens> {
  return apiFetch<AuthTokens>('/auth/token/refresh', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify({ refreshToken: refreshTokenValue }),
  });
}

export async function verifyEmail(token: string): Promise<{ message: string }> {
  return apiFetch<{ message: string }>('/auth/verify-email', {
    method: 'POST',
    body: JSON.stringify({ token }),
  });
}

export async function getMe(token: string): Promise<MeResponse> {
  return apiFetch<MeResponse>('/auth/me', { token });
}

export async function ssoGoogle(
  code: string,
  redirectUri: string,
): Promise<AuthTokens & { user: { uuid: string; email: string } }> {
  return apiFetch('/auth/sso/google', {
    method: 'POST',
    body: JSON.stringify({ code, redirectUri }),
  });
}

export async function ssoMicrosoft(
  code: string,
  redirectUri: string,
): Promise<AuthTokens & { user: { uuid: string; email: string } }> {
  return apiFetch('/auth/sso/microsoft', {
    method: 'POST',
    body: JSON.stringify({ code, redirectUri }),
  });
}
