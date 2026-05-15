import { useEffect, useState } from 'react';
import { useRouter } from 'next/router';
import Box from '@mui/material/Box';
import CircularProgress from '@mui/material/CircularProgress';
import Typography from '@mui/material/Typography';
import Alert from '@mui/material/Alert';
import { ssoGoogle } from '../../../lib/auth';
import { useAuth } from '../../../lib/auth-context';

export default function GoogleCallbackPage() {
  const router = useRouter();
  const { setTokens } = useAuth();
  const [error, setError] = useState('');

  useEffect(() => {
    if (!router.isReady) return;

    // Google returns authorization code in query params (Authorization Code flow)
    const code = router.query.code as string | undefined;
    const errorParam = router.query.error as string | undefined;

    if (errorParam) {
      setError(`Google denied access: ${errorParam}`);
      return;
    }

    if (!code) {
      setError('No authorization code received from Google.');
      return;
    }

    const redirectUri = `${window.location.origin}/auth/callback/google`;

    ssoGoogle(code, redirectUri)
      .then((res) => {
        setTokens(res.token);
        router.push('/');
      })
      .catch((err) => {
        setError(err instanceof Error ? err.message : 'Google SSO failed.');
      });
  }, [router.isReady, router.query, router, setTokens]);

  if (error) {
    return (
      <Box sx={{ minHeight: '100vh', display: 'flex', alignItems: 'center', justifyContent: 'center', p: 2 }}>
        <Alert severity="error">{error}</Alert>
      </Box>
    );
  }

  return (
    <Box sx={{ minHeight: '100vh', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center' }}>
      <CircularProgress />
      <Typography sx={{ mt: 2 }}>Signing in with Google...</Typography>
    </Box>
  );
}
