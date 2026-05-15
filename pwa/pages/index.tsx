import Head from "next/head";
import Box from "@mui/material/Box";
import Typography from "@mui/material/Typography";
import Button from "@mui/material/Button";
import Stack from "@mui/material/Stack";
import Chip from "@mui/material/Chip";

export default function Home() {
  return (
    <>
      <Head>
        <title>API Platform Skeleton</title>
      </Head>
      <Box
        sx={{
          minHeight: "100vh",
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          justifyContent: "center",
          bgcolor: "background.default",
          p: 4,
        }}
      >
        <Typography variant="h3" gutterBottom sx={{ fontWeight: 700 }}>
          API Platform Skeleton
        </Typography>
        <Typography variant="subtitle1" color="text.secondary" sx={{ mb: 4 }}>
          API First · Mobile First — AI-assisted project starter
        </Typography>
        <Stack direction="row" spacing={2} sx={{ mb: 6 }}>
          <Chip label="Symfony 7.2" variant="outlined" />
          <Chip label="API Platform 4" variant="outlined" />
          <Chip label="Next.js" variant="outlined" />
        </Stack>
        <Stack direction="row" spacing={2}>
          <Button variant="contained" href="/docs">
            API Docs
          </Button>
          <Button variant="outlined" href="http://localhost:8025">
            Mailer
          </Button>
        </Stack>
      </Box>
    </>
  );
}
