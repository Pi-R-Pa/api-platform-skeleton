import "../styles/globals.css";
import Layout from "../components/common/Layout";
import type { AppProps } from "next/app";
import type { DehydratedState } from "@tanstack/react-query";
import { CssVarsProvider, extendTheme } from "@mui/material/styles";
import CssBaseline from "@mui/material/CssBaseline";
import { AuthProvider } from "../lib/auth-context";
import Script from "next/script";

const theme = extendTheme();

const umamiUrl = process.env.NEXT_PUBLIC_UMAMI_URL;
const umamiWebsiteId = process.env.NEXT_PUBLIC_UMAMI_WEBSITE_ID;

function MyApp({ Component, pageProps }: AppProps<{ dehydratedState: DehydratedState }>) {
  return (
    <CssVarsProvider theme={theme}>
      <CssBaseline />
      <AuthProvider>
        <Layout dehydratedState={pageProps.dehydratedState}>
          <Component {...pageProps} />
        </Layout>
      </AuthProvider>
      {umamiUrl && umamiWebsiteId && (
        <Script
          src={`${umamiUrl}/script.js`}
          data-website-id={umamiWebsiteId}
          strategy="afterInteractive"
        />
      )}
    </CssVarsProvider>
  );
}

export default MyApp;
