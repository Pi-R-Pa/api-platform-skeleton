/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  output: 'standalone',
  transpilePackages: ['@mui/material', '@mui/icons-material', '@mui/system', '@mui/utils'],
}

module.exports = nextConfig
