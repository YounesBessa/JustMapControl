/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Base URL of the api_lol back end, with a trailing slash. */
  readonly VITE_API_URL: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
