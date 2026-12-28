import { Component, __ } from '../wp';
import Button from './ui/Button';
import { Card } from './ui/Card';
import { Icon } from './icons';

interface ErrorBoundaryProps {
  children?: any;
  resetKey?: string | number;
  title?: string;
  fallback?: (error: Error, reset: () => void) => any;
}

interface ErrorBoundaryState {
  error: Error | null;
}

/**
 * React error boundary that catches runtime rendering errors inside the RTMKit dashboard
 * or Elementor QuickStart library and displays a recoverable fallback UI.
 */
export default class ErrorBoundary extends Component<ErrorBoundaryProps, ErrorBoundaryState> {
  constructor(props: ErrorBoundaryProps) {
    super(props);
    this.state = { error: null };
  }

  static getDerivedStateFromError(error: unknown): ErrorBoundaryState {
    return {
      error: error instanceof Error ? error : new Error(String(error ?? 'Unknown error')),
    };
  }

  componentDidCatch(error: Error, info: { componentStack?: string }): void {
    // eslint-disable-next-line no-console
    console.error('[RTMKit ErrorBoundary]', error, info?.componentStack ?? '');
  }

  componentDidUpdate(prevProps: ErrorBoundaryProps): void {
    if (this.state.error && prevProps.resetKey !== this.props.resetKey) {
      this.setState({ error: null });
    }
  }

  handleReset = (): void => {
    this.setState({ error: null });
  };

  render() {
    const { error } = this.state;
    const { children, fallback, title } = this.props;

    if (!error) {
      return children ?? null;
    }

    if (typeof fallback === 'function') {
      return fallback(error, this.handleReset);
    }

    return (
      <Card className="rtm-error-boundary" role="alert">
        <div className="rtm-error-boundary__inner">
          <span className="rtm-error-boundary__icon" aria-hidden="true">
            <Icon name="alert" size={24} />
          </span>
          <h2 className="rtm-error-boundary__title">
            {title ?? __('Something went wrong', 'rometheme-for-elementor')}
          </h2>
          <p className="rtm-error-boundary__desc">
            {__(
              'An unexpected error occurred while rendering this section. You can retry or reload the page.',
              'rometheme-for-elementor',
            )}
          </p>
          {error.message && (
            <pre className="rtm-error-boundary__detail">{error.message}</pre>
          )}
          <div className="rtm-error-boundary__actions">
            <Button variant="primary" icon="refresh" onClick={this.handleReset}>
              {__('Try Again', 'rometheme-for-elementor')}
            </Button>
            <Button onClick={() => window.location.reload()}>
              {__('Reload Page', 'rometheme-for-elementor')}
            </Button>
          </div>
        </div>
      </Card>
    );
  }
}
