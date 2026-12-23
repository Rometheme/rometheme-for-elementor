// import { cloneElement, isValidElement } from '../wp';

// interface DataTourInitiateProps {
//   tourKey: string;
//   children?: any;
// }

// export default function DataTourInitiate({ tourKey, children }: DataTourInitiateProps) {
//   if (!isValidElement(children)) {
//     throw new Error('DataTourInitiate requires exactly one valid React element as its child.');
//   }

//   const childRef = children.ref;
//   const setTourTarget = (element: HTMLElement | null) => {
//     if (element) {
//       element.setAttribute('data-tour', tourKey);
//     }

//     if (typeof childRef === 'function') {
//       childRef(element);
//     } else if (childRef && typeof childRef === 'object') {
//       childRef.current = element;
//     }
//   };

//   return cloneElement(children, { ref: setTourTarget });
// }

import { Component as WPComponent, cloneElement, isValidElement } from "../wp";

interface DataTourInitiateProps {
  tourKey: string;
  children?: any;
}

/**
 * Minimal base class shape with generic props; runtime uses wp.element.Component.
 */
interface BaseComponent<P> {
  readonly props: Readonly<P>;
}
const Component = WPComponent as unknown as new <P = {}>(
  props: P,
) => BaseComponent<P>;

const FORWARD_REF = Symbol.for("react.forward_ref");
const MEMO = Symbol.for("react.memo");

/** Reference to wp.element.findDOMNode (React 18). */
const findDOMNode: ((inst: any) => any) | undefined = (window as any).wp
  ?.element?.findDOMNode;

/**
 * Checks whether a React child element accepts a direct DOM ref (host or forwardRef).
 *
 * @param child - React element to inspect.
 * @returns True if the element accepts a direct DOM ref.
 */
function acceptsRef(child: any): boolean {
  let type = child.type;
  if (typeof type === "string") return true;
  if (type?.$$typeof === MEMO) type = type.type;
  return type?.$$typeof === FORWARD_REF;
}

export default class DataTourInitiate extends Component<DataTourInitiateProps> {
  private target: HTMLElement | null = null;
  private refNode: HTMLElement | null = null;
  private observer: MutationObserver | null = null;

  /** Stable ref callback to avoid re-invoking refs on every render. */
  private setRef = (el: any) => {
    const childRef = (this.props.children as any)?.ref;
    if (typeof childRef === "function") childRef(el);
    else if (childRef && typeof childRef === "object") childRef.current = el;

    this.refNode = el instanceof HTMLElement ? el : null;
    if (this.refNode) this.apply();
  };

  private resolveNode(): HTMLElement | null {
    if (this.refNode) return this.refNode;

    try {
      const node = findDOMNode?.(this);
      return node instanceof HTMLElement ? node : null;
    } catch {
      return null;
    }
  }

  private apply = () => {
    const next = this.resolveNode();

    if (this.target && this.target !== next) {
      this.target.removeAttribute("data-tour");
    }
    this.target = next;
    this.target?.setAttribute("data-tour", this.props.tourKey);
  };

  componentDidMount() {
    this.apply();

    // Observe parent in case the child swaps its root DOM element internally.
    const parent = this.target?.parentElement;
    if (parent) {
      this.observer = new MutationObserver(this.apply);
      this.observer.observe(parent, { childList: true });
    }
  }

  componentDidUpdate() {
    this.apply();
  }

  componentWillUnmount() {
    this.observer?.disconnect();
    this.target?.removeAttribute("data-tour");
    this.target = null;
    this.refNode = null;
  }

  render() {
    const { children } = this.props;
    if (isValidElement(children) && acceptsRef(children)) {
      return cloneElement(children as any, {
        "data-tour": this.props.tourKey,
        ref: this.setRef,
      });
    }
    if (isValidElement(children)) {
      return cloneElement(children as any, { "data-tour": this.props.tourKey });
    }
    return children;
  }
}
