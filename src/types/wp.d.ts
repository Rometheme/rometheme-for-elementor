// import { React } from "@/wp";

declare const wp: Record<string, any>;

interface Window {
  wp: Record<string, any>;
  MY_PLUGIN?: {
    restUrl?: string;
    nonce?: string;
    adminUrl?: string;
    pluginUrl?: string;
    version?: string;
    ajaxUrl?: string;
    legacyNonce?: string;
    lockedMenus?: string[];
    language?: string;
    review?: import('./review').ReviewBackendConfig;
    [key: string]: unknown;
  };
  RTMKIT_DASHBOARD?: Window['MY_PLUGIN'];
  RTMKIT_QUICKSTART?: import('./quickstart').QuickStartConfig;
  RTMKitQuickStart?: import('./quickstart').QuickStartApi;
}

declare namespace JSX {
  interface Element {}
  interface IntrinsicAttributes {
    key?: string | number;
  }
  interface IntrinsicElements {
    [elemName: string]: any;
  }
}
declare module React {
  interface HTMLAttributes<T> {
    T?: any;
  }
}
declare module "*.scss";
declare module "*.css";
