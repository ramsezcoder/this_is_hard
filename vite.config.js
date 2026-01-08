import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'path';

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const apiTarget = env.VITE_API_TARGET || 'http://localhost:8000';

  return {
    plugins: [react()],
    assetsInclude: ['**/*.json', '**/*.JPG', '**/*.jpg', '**/*.jpeg', '**/*.PNG', '**/*.png'],
    resolve: {
      alias: {
        '@': path.resolve(process.cwd(), './src'),
      },
    },
    // Production build optimized for Apache shared hosting (Hostinger)
    build: {
      outDir: 'dist',
      sourcemap: false,
      // Ensure stable asset filenames for caching
      assetsDir: 'assets',
      // Prevent chunking issues on Apache
      rollupOptions: {
        output: {
          // Stable naming for better cache control
          entryFileNames: 'assets/[name].[hash].js',
          chunkFileNames: 'assets/[name].[hash].js',
          assetFileNames: 'assets/[name].[hash].[ext]',
          // Force ES module format (required for modern browsers)
          format: 'es',
        },
      },
      // Ensure modules are properly recognized
      target: 'esnext',
      minify: 'terser',
      // Copy public directory (including .htaccess) to dist
      copyPublicDir: true,
    },
    // Root base path - adjust if deploying to subdirectory
    // For root deployment: base: '/'
    // For subdirectory: base: '/subdirectory/'
    base: '/',
    server: {
      port: 3000,
      host: true,
      proxy: {
        '/api': {
          target: apiTarget,
          changeOrigin: true,
          secure: false,
        },
      },
    },
  };
});
