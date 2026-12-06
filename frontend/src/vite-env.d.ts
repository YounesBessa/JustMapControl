/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Base URL of the API (api/ folder), with a trailing slash, e.g. "/api/". */
  readonly VITE_API_URL: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
