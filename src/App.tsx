import { __, useEffect, useWpFilter } from "./wp";
import { usePath } from "./router";
import { useTour } from "./hooks/useTour";
import { findMenuItem, useMenu } from "./data/menu";
import { usePinnedAdminMenu } from "./hooks/usePinnedAdminMenu";
import ErrorBoundary from "./components/ErrorBoundary";
import Sidebar from "./components/Sidebar";
import ReviewPrompt from "./components/ReviewPrompt";
import EmptyPage from "./pages/EmptyPage";
import PopupBuilder from "./pages/PopupBuilder";
import QuickStart from "./pages/QuickStart";
import Widgets from "./pages/Widgets";
import Extensions from "./pages/Extensions";
import TemplateKits from "./pages/TemplateKits";
import SiteBuilder from "./pages/SiteBuilder";
import FormBuilder from "./pages/FormBuilder";
import MegaMenuBuilder from "./pages/MegaMenuBuilder";
import Settings from "./pages/Settings";
import SystemInfo from "./pages/SystemInfo";
import Mcp from "./pages/Mcp";
import Changelog from "./pages/Changelog";

export interface RegisteredPageProps {
  onNavigate: (path: string) => void;
  params: URLSearchParams;
}

export type RegisteredPageComponent = (props: RegisteredPageProps) => any;

export default function App() {
  const [path, navigate, params] = usePath();
  const { startTourForPage } = useTour();
  const menu = useMenu();
  const item = findMenuItem(path, menu);
  const externalPages = useWpFilter<Record<string, RegisteredPageComponent>>(
    "rtmkit.pages",
    {},
  );
  const ExternalPage = externalPages[path];

  usePinnedAdminMenu();

  useEffect(() => {
    startTourForPage(path);
  }, [path, startTourForPage]);

  return (
    <div className="rtm-layout">
      <Sidebar currentPath={path} onNavigate={navigate} />
      <main className="rtm-content">
        <ErrorBoundary resetKey={path}>
        {ExternalPage ? (
          <ExternalPage onNavigate={navigate} params={params} />
        ) : path === "" ? (
          <QuickStart onNavigate={navigate} />
        ) : path === "changelog" ? (
          <Changelog />
        ) : path === "widgets" ? (
          <Widgets addon={params.get("addon") ?? ""} onNavigate={navigate} />
        ) : path === "modules" ? (
          <Extensions onNavigate={navigate} />
        ) : path === "templates" ? (
          <TemplateKits />
        ) : path === "themebuilder" ? (
          <SiteBuilder key={path} />
        ) : path === "woo-builder" ? (
          <SiteBuilder
            key={path}
            page="woo-builder"
            title={__("Woo Builder ✨", "my-plugin")}
            builderName={__("Woo Builder", "my-plugin")}
          />
        ) : path === "form-builder" ? (
          <FormBuilder onNavigate={navigate} />
        ) : path === "mega-menu" ? (
          <MegaMenuBuilder onNavigate={navigate} />
        ) : path === "popup-builder" ? (
          <PopupBuilder onNavigate={navigate} />
        ) : path === "settings" ? (
          <Settings onNavigate={navigate} />
        ) : path === "system" ? (
          <SystemInfo />
        ) : path === "mcp" ? (
          <Mcp />
        ) : (
          <EmptyPage
            title={
              item ? item.title : __("Halaman tidak ditemukan", "my-plugin")
            }
          />
        )}
        </ErrorBoundary>
      </main>
      <ReviewPrompt />
    </div>
  );
}
