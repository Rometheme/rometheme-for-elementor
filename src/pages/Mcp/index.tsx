import { useEffect, useRef, useState, __ } from "../../wp";
import {
  Badge,
  Button,
  CheckList,
  SwitchField,
  TextField,
  Toast,
} from "../../components/ui";
import PageHeader from "../../components/PageHeader";
import PanelCard from "../../components/PanelCard";
import CopyField from "../../components/CopyField";
import NoticeCard from "../../components/NoticeCard";
import ResourceState from "../../components/ResourceState";
import { useMcp } from "../../hooks/useMcp";
import { useToast } from "../../hooks/useToast";
import { useReveal } from "../../motion/useReveal";
import McpListItem from "./McpListItem";
import SecretBox from "./SecretBox";
import { useTour } from "@/hooks/useTour";
import DataTourInitiate from "@/components/DataTourInitiate";

export default function Mcp() {
  const { toast, show, dismiss } = useToast();
  const mcp = useMcp(show);
  const scope = useRef(null);
  const data = mcp.data;
  const [write, setWrite] = useState(false);
  const [tokenName, setTokenName] = useState("");
  const [clientName, setClientName] = useState("");
  const [redirectUri, setRedirectUri] = useState("");
  const { startTour } = useTour();

  useEffect(() => {
    if (data?.available) setWrite(data.write);
  }, [data?.write]);

  useReveal(scope, {
    selector: "[data-reveal-item]",
    stagger: 0.03,
    dependencies: [!!data],
  });

  const header = (
    <PageHeader
      action={
        <Button onClick={() => startTour("mcp")}>
          {__("Start MCP tour", "my-plugin")}
        </Button>
      }
      title={__("MCP ✨", "my-plugin")}
      meta={
        <span className="rtm-mcp__meta">
          {data?.license && (
            <Badge tone="neutral" dot={false}>
              {__("License:", "my-plugin")} {data.license}
            </Badge>
          )}
        </span>
      }
    />
  );

  if (!data || !data.available) {
    return (
      <div ref={scope} className="rtm-page rtm-mcp">
        {header}
        {!data ? (
          <ResourceState
            error={mcp.error}
            loading={mcp.loading}
            label={__("Loading MCP", "my-plugin")}
            skeleton="mcp"
            onRetry={() => mcp.reload()}
          />
        ) : (
          <NoticeCard
            icon="lock"
            title={__("RTMKit MCP is not available", "my-plugin")}
            text={__(
              "Update and activate the RTMKit plugin to use the Model Context Protocol connector.",
              "my-plugin",
            )}
          />
        )}
      </div>
    );
  }

  const createToken = async () => {
    if (await mcp.createToken(tokenName.trim())) setTokenName("");
  };

  const createClient = async () => {
    if (await mcp.createClient(clientName.trim(), redirectUri.trim())) {
      setClientName("");
      setRedirectUri("");
    }
  };

  const revoke = (id: string) => {
    if (window.confirm(__("Revoke access for this app?", "my-plugin")))
      mcp.revoke(id);
  };

  const removeClient = (id: string) => {
    if (
      window.confirm(
        __(
          "Delete this client? Apps connected through it will be disconnected.",
          "my-plugin",
        ),
      )
    )
      mcp.deleteClient(id);
  };

  return (
    <div ref={scope} className="rtm-page rtm-mcp">
      {header}

      <p className="rtm-mcp__intro">
        {__(
          "Let AI assistants read and build Elementor pages through the Model Context Protocol. This feature is production ready, so you can start build with RTMKit",
          "my-plugin",
        )}
      </p>

      <div className="rtm-mcp__grid" data-tour="mcp-integration">
        <PanelCard
          title={__("Permissions", "my-plugin")}
          icon="settings"
          className="rtm-mcp__card"
        >
          <SwitchField
            className="rtm-mcp__switch"
            label={__("Allow Write Operations", "my-plugin")}
            description={__(
              "Off = read-only. When on, changes are still limited by the edit_post capability of the connected user.",
              "my-plugin",
            )}
            checked={write}
            showState={false}
            togglePosition="start"
            onChange={setWrite}
          />
          <div className="rtm-mcp__footer">
            <Button
              variant="primary"
              icon="save"
              loading={mcp.busy === "write"}
              disabled={write === data.write}
              onClick={() => mcp.saveWrite(write)}
            >
              {__("Save Changes", "my-plugin")}
            </Button>
          </div>
        </PanelCard>

        <PanelCard
          title={__("Connection", "my-plugin")}
          icon="link"
          className="rtm-mcp__card"
        >
          <div className="rtm-mcp__block">
            <h3 className="rtm-mcp__label">
              {__("MCP Endpoint", "my-plugin")}
            </h3>
            <CopyField value={data.endpoint} />
            <p className="rtm-mcp__help">
              {__(
                "In Claude, open Settings → Connectors → Add custom connector and paste this URL. You will be asked to sign in to this site and approve access. Clients without OAuth support can use a WordPress Application Password instead.",
                "my-plugin",
              )}
            </p>
          </div>
          <div className="rtm-mcp__block">
            <h3 className="rtm-mcp__label">
              {__("Requirements", "my-plugin")}
            </h3>
            <CheckList items={data.requirements} />
          </div>
        </PanelCard>
      </div>
      
      <DataTourInitiate tourKey="mcp-token">
        <PanelCard
          title={__("Connected Apps & Access Tokens", "my-plugin")}
          icon="shield-check"
        >
          <div className="rtm-mcp__block">
            <h3 className="rtm-mcp__label">
              {__("Generate Access Token", "my-plugin")}
            </h3>
            <p className="rtm-mcp__help">
              {__(
                "For clients that cannot sign in with OAuth. The token acts as your account on the MCP endpoint only, and stays valid until revoked.",
                "my-plugin",
              )}
            </p>
            <TextField
              label={__("Token name", "my-plugin")}
              hideLabel
              value={tokenName}
              placeholder={__("Token name, e.g. Claude", "my-plugin")}
              maxLength={100}
              onChange={setTokenName}
              action={
                <Button
                  variant="primary"
                  icon="key"
                  loading={mcp.busy === "token"}
                  onClick={createToken}
                >
                  {__("Generate Token", "my-plugin")}
                </Button>
              }
            />
          </div>

          {data.newToken && (
            <SecretBox
              title={__("Your new access token", "my-plugin")}
              note={__(
                "Copy it now, it will not be shown again. Paste the Connector URL into your MCP client, or send the token as an Authorization: Bearer header.",
                "my-plugin",
              )}
              fields={[
                {
                  label: __("Connector URL", "my-plugin"),
                  value: data.newToken.connectorUrl,
                },
                { label: __("Token", "my-plugin"), value: data.newToken.token },
              ]}
            />
          )}

          {data.grants.length ? (
            <ul className="rtm-mcp-list">
              {data.grants.map((grant) => (
                <McpListItem
                  key={grant.id}
                  title={grant.name}
                  badge={
                    grant.personal ? __("Access Token", "my-plugin") : undefined
                  }
                  meta={`${__("User:", "my-plugin")} ${grant.user} · ${__("Connected:", "my-plugin")} ${grant.created} · ${__("Last used:", "my-plugin")} ${grant.lastUsed || "—"}`}
                  actionLabel={__("Revoke", "my-plugin")}
                  busy={mcp.busy === `revoke:${grant.id}`}
                  onAction={() => revoke(grant.id)}
                />
              ))}
            </ul>
          ) : (
            <p className="rtm-mcp__help rtm-mcp__empty">
              {__(
                "No apps or access tokens yet. Apps appear here after a user approves access.",
                "my-plugin",
              )}
            </p>
          )}
        </PanelCard>
      </DataTourInitiate>
      
      <DataTourInitiate tourKey="mcp-oauth">
        <PanelCard title={__("OAuth Clients", "my-plugin")} icon="key">
          <p className="rtm-mcp__help">
            {__(
              "Use this only when a client such as Gemini asks for a Client ID and Client Secret. The Redirect URI is the client's callback address, not this site: in Gemini click Copy redirect URI in the connector dialog and paste it here. Then enter the generated Client ID and Client Secret back in the client. Claude does not need this.",
              "my-plugin",
            )}
          </p>
          <div className="rtm-mcp__form">
            <TextField
              label={__("Client name", "my-plugin")}
              hideLabel
              value={clientName}
              placeholder={__("Client name, e.g. Gemini", "my-plugin")}
              maxLength={100}
              onChange={setClientName}
            />
            <TextField
              label={__("Redirect URI", "my-plugin")}
              hideLabel
              type="url"
              value={redirectUri}
              placeholder={__("Redirect URI (https://...)", "my-plugin")}
              onChange={setRedirectUri}
              action={
                <Button
                  variant="primary"
                  icon="key"
                  loading={mcp.busy === "client"}
                  disabled={!redirectUri.trim()}
                  onClick={createClient}
                >
                  {__("Create Client", "my-plugin")}
                </Button>
              }
            />
          </div>

          {data.newClient && (
            <SecretBox
              title={__("Your new OAuth client", "my-plugin")}
              note={__(
                "Copy the secret now, it will not be shown again.",
                "my-plugin",
              )}
              fields={[
                {
                  label: __("Client ID", "my-plugin"),
                  value: data.newClient.clientId,
                },
                {
                  label: __("Client Secret", "my-plugin"),
                  value: data.newClient.clientSecret,
                },
              ]}
            />
          )}

          {data.clients.length > 0 && (
            <ul className="rtm-mcp-list">
              {data.clients.map((client) => (
                <McpListItem
                  key={client.id}
                  title={client.name}
                  meta={`${client.id} · ${client.redirectUris.join(", ")}`}
                  actionLabel={__("Delete", "my-plugin")}
                  busy={mcp.busy === `client:${client.id}`}
                  onAction={() => removeClient(client.id)}
                />
              ))}
            </ul>
          )}
        </PanelCard>
      </DataTourInitiate>

      <Toast toast={toast} onDismiss={dismiss} />
    </div>
  );
}
