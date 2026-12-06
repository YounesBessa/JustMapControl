import { defineConfig } from "vitest/config";
import react from "@vitejs/plugin-react";

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    // Same dev port as the former Create React App setup.
    port: 3000,
    // Without VITE_API_URL, /api/ is proxied to the API started by compose.demo.yaml.
    proxy: { "/api/": process.env.API_PROXY_TARGET ?? "http://localhost:4101" },
  },
  build: {
    // Same output folder as the former Create React App setup (ignored by git).
    outDir: "build",
  },
  test: {
    environment: "jsdom",
    restoreMocks: true,
  },
});
