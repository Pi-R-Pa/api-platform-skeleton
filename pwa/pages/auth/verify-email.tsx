import { useEffect, useState } from 'react';
import Head from 'next/head';
import { useRouter } from 'next/router';
import Box from '@mui/material/Box';
import Card from '@mui/material/Card';
import CardContent from '@mui/material/CardContent';
import Typography from '@mui/material/Typography';
import Alert from '@mui/material/Alert';
import CircularProgress from '@mui/material/CircularProgress';
import Button from '@mui/material/Button';
import { verifyEmail } from '../../lib/auth';

export default function VerifyEmailPage() {
  const router = useRouter();
  const { token } = router.query;
  const [status, setStatus] = useState<'loading' | 'success' | 'error'>('loading');
  const [message, setMessage] = useState('');

  useEffect(() => {
    if (!token || typeof token !== 'string') return;

    verifyEmail(token)
      .then((res) => {
        setStatus('success');
        setMessage(res.message);
      })
      .catch((err) => {
        setStatus('error');
        setMessage(err instanceof Error ? err.message : 'Verification failed.');
      });
  }, [token]);

  if (!token) {
    return (
      <>
        <Head>
          <title>Verify Email — API Platform Skeleton</title>
        </Head>
        <Box
          sx={{
            minHeight: '100vh',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            p: 2,
          }}
        >
          <Card sx={{ maxWidth: 440, width: '100%' }}>
            <CardContent sx={{ p: 4, textAlign: 'center' }}>
              <Typography variant="h5" gutterBottom sx={{ fontWeight: 700 }}>
                Email Verification
              </Typography>
              <Alert severity="warning">No verification token provided.</Alert>
            </CardContent>
          </Card>
        </Box>
      </>
    );
  }

  return (
    <>
      <Head>
        <title>Verify Email — API Platform Skeleton</title>
      </Head>
      <Box
        sx={{
          minHeight: '100vh',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          p: 2,
        }}
      >
        <Card sx={{ maxWidth: 440, width: '100%' }}>
          <CardContent sx={{ p: 4, textAlign: 'center' }}>
            <Typography variant="h5" gutterBottom sx={{ fontWeight: 700 }}>
              Email Verification
            </Typography>

            {status === 'loading' && <CircularProgress sx={{ mt: 2 }} />}
            {status === 'success' && (
              <>
                <Alert severity="success" sx={{ mb: 2 }}>{message}</Alert>
                <Button variant="contained" href="/auth/login">
                  Sign in
                </Button>
              </>
            )}
            {status === 'error' && (
              <Alert severity="error">{message}</Alert>
            )}
          </CardContent>
        </Card>
      </Box>
    </>
  );
}
