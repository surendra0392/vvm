import inertia from '@inertiajs/vite';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig(({ isSsrBuild }) => ({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
        }),
        inertia({ ssr: { host: '127.0.0.1' } }),
        react(),
        tailwindcss(),
    ],
    build: isSsrBuild
        ? undefined
        : {
              rollupOptions: {
                  output: {
                      manualChunks(id) {
                          if (
                              id.includes('node_modules/react/') ||
                              id.includes('node_modules/react-dom/') ||
                              id.includes('node_modules/scheduler/')
                          ) {
                              return 'vendor-react';
                          }
                          if (
                              id.includes('node_modules/gsap') ||
                              id.includes('node_modules/@gsap')
                          ) {
                              return 'vendor-gsap';
                          }
                          if (id.includes('node_modules/lucide-react')) {
                              return 'vendor-icons';
                          }
                          return undefined;
                      },
                  },
              },
          },
}));
