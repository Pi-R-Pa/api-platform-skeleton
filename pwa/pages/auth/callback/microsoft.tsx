import { useEffect, useState } from 'react';
import { useRouter } from 'next/router';
import Box from '@mui/material/Box';
import CircularProgress from '@mui/material/CircularProgress';
import Typography from '@mui/material/Typography';
import Alert from '@mui/material/Alert';
import { ssoMicrosoft } from '../../../lib/auth';
import { useAuth } from '../../../lib/auth-context';

export default function MicrosoftCallbackPage() {
  const router = useRouter();
  const { setTokens } = useAuth();
  const [error, setError] = useState('');

  useEffect(() => {
    const { code } = router.query;

    if (!code || typeof code !== 'string') return;

    const redirectUri = `${window.location.origin}/auth/callback/microsoft`;

    ssoMicrosoft(code, redirectUri)
      .then((res) => {
        setTokens(res.token);
        router.push('/');
      })
      .catch((err) => {
        setError(err instanceof Error ? err.message : 'Microsoft SSO failed.');
      });
  }, [router, router.query, setTokens]);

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
      <Typography sx={{ mt: 2 }}>Signing in with Microsoft...</Typography>
    </Box>
  );
}
