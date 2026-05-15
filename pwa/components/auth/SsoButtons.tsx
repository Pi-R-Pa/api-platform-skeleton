import Button from '@mui/material/Button';
import Stack from '@mui/material/Stack';
import GoogleIcon from '@mui/icons-material/Google';

const GOOGLE_CLIENT_ID = process.env.NEXT_PUBLIC_GOOGLE_CLIENT_ID || '';
const MICROSOFT_CLIENT_ID = process.env.NEXT_PUBLIC_MICROSOFT_CLIENT_ID || '';

export default function SsoButtons() {
  const handleGoogleLogin = () => {
    if (!GOOGLE_CLIENT_ID) {
      window.alert('Google SSO is not configured. Please set NEXT_PUBLIC_GOOGLE_CLIENT_ID.');
      return;
    }

    const redirectUri = `${window.location.origin}/auth/callback/google`;
    const scope = 'openid email profile';
    const url = `https://accounts.google.com/o/oauth2/v2/auth?client_id=${GOOGLE_CLIENT_ID}&redirect_uri=${encodeURIComponent(redirectUri)}&response_type=code&scope=${encodeURIComponent(scope)}&access_type=offline&prompt=select_account`;
    window.location.href = url;
  };

  const handleMicrosoftLogin = () => {
    if (!MICROSOFT_CLIENT_ID) {
      window.alert('Microsoft SSO is not configured. Please set NEXT_PUBLIC_MICROSOFT_CLIENT_ID.');
      return;
    }

    const redirectUri = `${window.location.origin}/auth/callback/microsoft`;
    const scope = 'openid email profile';
    const url = `https://login.microsoftonline.com/common/oauth2/v2.0/authorize?client_id=${MICROSOFT_CLIENT_ID}&redirect_uri=${encodeURIComponent(redirectUri)}&response_type=code&scope=${encodeURIComponent(scope)}`;
    window.location.href = url;
  };

  return (
    <Stack spacing={1.5}>
      <Button
        variant="outlined"
        fullWidth
        startIcon={<GoogleIcon />}
        onClick={handleGoogleLogin}
        sx={{ textTransform: 'none' }}
      >
        Continue with Google
      </Button>
      <Button
        variant="outlined"
        fullWidth
        startIcon={<MicrosoftIcon />}
        onClick={handleMicrosoftLogin}
        sx={{ textTransform: 'none' }}
      >
        Continue with Microsoft
      </Button>
    </Stack>
  );
}

function MicrosoftIcon() {
  return (
    <svg width="20" height="20" viewBox="0 0 21 21" fill="none" xmlns="http://www.w3.org/2000/svg">
      <rect x="1" y="1" width="9" height="9" fill="#F25022" />
      <rect x="11" y="1" width="9" height="9" fill="#7FBA00" />
      <rect x="1" y="11" width="9" height="9" fill="#00A4EF" />
      <rect x="11" y="11" width="9" height="9" fill="#FFB900" />
    </svg>
  );
}
