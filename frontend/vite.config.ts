import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    // Same dev port as the former Create React App setup.
    port: 3000,
  },
  build: {
    // Same output folder as the former Create React App setup (ignored by git).
    outDir: "build",
  },
});
