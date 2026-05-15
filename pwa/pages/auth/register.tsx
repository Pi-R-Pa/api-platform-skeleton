import { useState, FormEvent } from 'react';
import Head from 'next/head';
import Link from 'next/link';
import { useRouter } from 'next/router';
import Box from '@mui/material/Box';
import Card from '@mui/material/Card';
import CardContent from '@mui/material/CardContent';
import TextField from '@mui/material/TextField';
import Button from '@mui/material/Button';
import Typography from '@mui/material/Typography';
import Alert from '@mui/material/Alert';
import Divider from '@mui/material/Divider';
import CircularProgress from '@mui/material/CircularProgress';
import IconButton from '@mui/material/IconButton';
import InputAdornment from '@mui/material/InputAdornment';
import Visibility from '@mui/icons-material/Visibility';
import VisibilityOff from '@mui/icons-material/VisibilityOff';
import { useAuth } from '../../lib/auth-context';
import SsoButtons from '../../components/auth/SsoButtons';

const BLOCKED_DOMAINS = new Set([
  // yopmail family
  'yopmail.com', 'yopmail.fr', 'cool.fr.nf', 'jetable.fr.nf', 'courriel.fr.nf',
  'nospam.ze.tc', 'nomail.xl.cx', 'mega.zik.dj', 'speed.1s.fr',
  // mailinator family
  'mailinator.com', 'mailinator.net', 'mailinator.org', 'mailinator2.com',
  // guerrillamail family
  'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org', 'guerrillamail.de',
  'guerrillamail.biz', 'guerrillamail.info', 'guerrillamailblock.com',
  'sharklasers.com', 'grr.la', 'spam4.me',
  // trashmail family
  'trashmail.com', 'trashmail.at', 'trashmail.io', 'trashmail.me', 'trashmail.net',
  'trashmail.org', 'trashmail.fr', 'trashmail.es', 'trashmail.eu', 'trashmail.xyz',
  'trashemail.de', 'trashmailer.com', 'trashmails.com',
  'trash-mail.at', 'trash-mail.io',
  // 10minutemail family
  '10minutemail.com', '10minutemail.net', '10minutemail.org',
  // tempmail family
  'tempmail.com', 'temp-mail.org', 'tempmail.net', 'tempmail.ninja', 'tempmail2.com',
  'tempemail.com', 'tempemail.net', 'tempinbox.com', 'tempinbox.co.uk',
  'tempr.email', 'tempalias.com',
  // throwaway
  'throwam.com', 'throwaway.email',
  // other well-known providers
  'fakeinbox.com', 'mailnull.com', 'maildrop.cc', 'dispostable.com',
  'mintemail.com', 'discard.email',
  'spamgourmet.com', 'spamgourmet.net', 'spamgourmet.org',
  'mailnesia.com', 'mailsac.com', 'dodgit.com',
  'spamfree24.org', 'spamcorpse.com', 'mohmal.com',
  'getnada.com', 'nada.ltd', 'mailtemp.info',
  'getairmail.com', 'incognitomail.com',
  'wegwerfmail.de', 'wegwerfmail.net', 'wegwerfmail.org',
  'zehnminutenmail.de', 'sofort-mail.de',
  'spambox.us', 'spamcannon.com', 'spamtrap.ro',
  'spam.la', 'spam.su', 'spaml.com', 'spaml.de',
  'filzmail.com', 'klzlk.com', 'trbvm.com',
]);

function isDisposableEmail(email: string): boolean {
  const domain = email.split('@')[1]?.toLowerCase();
  return domain !== undefined && BLOCKED_DOMAINS.has(domain);
}

export default function RegisterPage() {
  const router = useRouter();
  const { register } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [loading, setLoading] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccess('');

    if (password !== confirmPassword) {
      setError('Passwords do not match.');
      return;
    }

    if (isDisposableEmail(email)) {
      setError('Disposable email addresses are not allowed. Please use a permanent email address.');
      return;
    }

    if (password.length < 8) {
      setError('Password must be at least 8 characters.');
      return;
    }

    setLoading(true);
    try {
      await register(email, password);
      setSuccess('Registration successful! Please check your email to verify your account.');
    } catch (err: unknown) {
      setError(err instanceof Error ? err.message : 'Registration failed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <>
      <Head>
        <title>Sign Up — API Platform Skeleton</title>
      </Head>
      <Box
        sx={{
          minHeight: '100vh',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          bgcolor: 'background.default',
          p: 2,
        }}
      >
        <Card sx={{ maxWidth: 440, width: '100%' }}>
          <CardContent sx={{ p: 4 }}>
            <Typography variant="h5" gutterBottom sx={{ fontWeight: 700, textAlign: 'center' }}>
              Create your account
            </Typography>
            <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', mb: 3 }}>
              Create an account to get started.
            </Typography>

            {error && <Alert severity="error" sx={{ mb: 2 }}>{error}</Alert>}
            {success && <Alert severity="success" sx={{ mb: 2 }}>{success}</Alert>}

            <Box component="form" onSubmit={handleSubmit} noValidate>
              <TextField
                label="Email"
                type="email"
                fullWidth
                required
                margin="normal"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                autoComplete="email"
              />
              <TextField
                label="Password"
                type={showPassword ? 'text' : 'password'}
                fullWidth
                required
                margin="normal"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                autoComplete="new-password"
                helperText="At least 8 characters"
                slotProps={{
                  input: {
                    endAdornment: (
                      <InputAdornment position="end">
                        <IconButton
                          aria-label={showPassword ? 'Hide password' : 'Show password'}
                          onClick={() => setShowPassword((v) => !v)}
                          edge="end"
                        >
                          {showPassword ? <VisibilityOff /> : <Visibility />}
                        </IconButton>
                      </InputAdornment>
                    ),
                  },
                }}
              />
              <TextField
                label="Confirm Password"
                type={showConfirmPassword ? 'text' : 'password'}
                fullWidth
                required
                margin="normal"
                value={confirmPassword}
                onChange={(e) => setConfirmPassword(e.target.value)}
                autoComplete="new-password"
                slotProps={{
                  input: {
                    endAdornment: (
                      <InputAdornment position="end">
                        <IconButton
                          aria-label={showConfirmPassword ? 'Hide password' : 'Show password'}
                          onClick={() => setShowConfirmPassword((v) => !v)}
                          edge="end"
                        >
                          {showConfirmPassword ? <VisibilityOff /> : <Visibility />}
                        </IconButton>
                      </InputAdornment>
                    ),
                  },
                }}
              />
              <Button
                type="submit"
                variant="contained"
                fullWidth
                size="large"
                disabled={loading}
                sx={{ mt: 2, mb: 2 }}
              >
                {loading ? <CircularProgress size={24} /> : 'Sign Up'}
              </Button>
            </Box>

            <Divider sx={{ my: 2 }}>or</Divider>

            <SsoButtons />

            <Typography variant="body2" sx={{ textAlign: 'center', mt: 3 }}>
              Already have an account?{' '}
              <Link href="/auth/login" style={{ color: 'inherit', fontWeight: 600 }}>
                Sign in
              </Link>
            </Typography>
          </CardContent>
        </Card>
      </Box>
    </>
  );
}
