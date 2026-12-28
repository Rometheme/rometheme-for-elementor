/**
 * Action Hooks System
 *
 * Provides a mechanism to execute callbacks when specific application
 * lifecycle events or operations occur.
 */
/**
 * Action Hooks System
 *
 * Provides a mechanism to execute callbacks when specific application
 * lifecycle events or operations occur.
 * Supports observing action registrations for dynamic extensions.
 */

export type ActionCallback = (...args: any[]) => unknown;

export interface ActionHookRegistration {
  id: number;
  namespace: string;
  callback: ActionCallback;
  priority: number;
}

export interface ActionHookChange {
  type: "added" | "removed";
  registration: ActionHookRegistration;
}

export class ActionHooks {
  private actions: Map<string, ActionHookRegistration[]> = new Map();

  private listeners: Map<string, Set<(change: ActionHookChange) => void>> =
    new Map();

  private nextId = 0;

  /**
   * Registers an action callback.
   *
   * @param hookName - Unique action hook identifier.
   * @param namespace - Addon namespace used to identify the registration.
   * @param callback - Callback executed when the action is triggered.
   * @param priority - Execution priority. Lower values execute first.
   */
  addAction(
    hookName: string,
    namespace: string,
    callback: ActionCallback,
    priority: number = 10,
  ): void {
    if (!this.actions.has(hookName)) {
      this.actions.set(hookName, []);
    }

    const callbacks = this.actions.get(hookName)!;

    // Prevent duplicate registration.
    if (
      callbacks.some(
        (item) => item.namespace === namespace && item.callback === callback,
      )
    ) {
      return;
    }

    const registration: ActionHookRegistration = {
      id: this.nextId++,
      namespace,
      callback,
      priority,
    };

    callbacks.push(registration);
    callbacks.sort((a, b) => a.priority - b.priority);

    // Notify extension slots about the new registration.
    this.notify(hookName, {
      type: "added",
      registration,
    });
  }

  /**
   * Executes all callbacks registered for a specific action hook.
   *
   * @param hookName - Unique action hook identifier.
   * @param args - Arguments passed to callbacks.
   */
  doAction(hookName: string, ...args: any[]): void {
    const callbacks = this.actions.get(hookName);

    if (!callbacks) {
      return;
    }

    // Use snapshot to prevent mutation during execution.
    [...callbacks].forEach((registration) => {
      this.invoke(hookName, registration, args);
    });
  }

  /**
   * Returns registered actions for a specific hook.
   *
   * @param hookName - Unique action hook identifier.
   * @returns Snapshot of registered actions.
   */
  getActions(hookName: string): ActionHookRegistration[] {
    return [...(this.actions.get(hookName) ?? [])];
  }

  /**
   * Executes one specific registered action.
   *
   * Used by extension slots to execute newly registered addons
   * without executing callbacks that have already been mounted.
   *
   * @param hookName - Unique action hook identifier.
   * @param registration - Action registration to execute.
   * @param args - Arguments passed to the callback.
   * @returns Callback result, if any.
   */
  runAction(
    hookName: string,
    registration: ActionHookRegistration,
    ...args: any[]
  ): unknown {
    const isRegistered = this.actions
      .get(hookName)
      ?.some((item) => item.id === registration.id);

    if (!isRegistered) {
      return undefined;
    }

    return this.invoke(hookName, registration, args);
  }

  /**
   * Subscribes to action registration changes.
   *
   * @param hookName - Unique action hook identifier.
   * @param callback - Called when an action is added or removed.
   * @returns Unsubscribe callback.
   */
  subscribe(
    hookName: string,
    callback: (change: ActionHookChange) => void,
  ): () => void {
    if (!this.listeners.has(hookName)) {
      this.listeners.set(hookName, new Set());
    }

    const listeners = this.listeners.get(hookName)!;

    listeners.add(callback);

    return () => {
      listeners.delete(callback);

      if (listeners.size === 0) {
        this.listeners.delete(hookName);
      }
    };
  }

  /**
   * Removes an action callback registration.
   *
   * @param hookName - Unique action hook identifier.
   * @param namespace - Addon namespace.
   */
  removeAction(hookName: string, namespace: string): void {
    const callbacks = this.actions.get(hookName);

    if (!callbacks) {
      return;
    }

    const index = callbacks.findIndex((item) => item.namespace === namespace);

    if (index === -1) {
      return;
    }

    const [registration] = callbacks.splice(index, 1);

    if (callbacks.length === 0) {
      this.actions.delete(hookName);
    }

    // Notify extension slots so they can execute cleanup.
    this.notify(hookName, {
      type: "removed",
      registration,
    });
  }

  /**
   * Executes an individual callback safely.
   *
   * @param hookName - Unique action hook identifier.
   * @param registration - Action registration.
   * @param args - Callback arguments.
   * @returns Callback result.
   */
  private invoke(
    hookName: string,
    registration: ActionHookRegistration,
    args: any[],
  ): unknown {
    try {
      return registration.callback(...args);
    } catch (error) {
      console.error(
        `Error in action hook "${hookName}" for namespace "${registration.namespace}":`,
        error,
      );

      return undefined;
    }
  }

  /**
   * Notifies subscribers about registration changes.
   *
   * @param hookName - Unique action hook identifier.
   * @param change - Registration change information.
   */
  private notify(hookName: string, change: ActionHookChange): void {
    const listeners = this.listeners.get(hookName);

    if (!listeners) {
      return;
    }

    [...listeners].forEach((callback) => {
      try {
        callback(change);
      } catch (error) {
        console.error(
          `Error notifying action listeners for "${hookName}":`,
          error,
        );
      }
    });
  }
}
/**
 * Filter Hooks System
 *
 * Provides a mechanism for sequential data transformation.
 * Each filter takes an input value and returns a transformed value
 * for the next filter in the chain.
 */

type HookCallback = {
  namespace: string;
  callback: Function;
  priority: number;
};

export class FilterHooks {
  private filters: Map<string, HookCallback[]> = new Map();

  private listeners: Map<string, Set<() => void>> = new Map();

  /**
   * Registers a filter callback.
   */
  addFilter(
    hookName: string,
    namespace: string,
    callback: Function,
    priority: number = 10,
  ): void {
    if (!this.filters.has(hookName)) {
      this.filters.set(hookName, []);
    }

    const callbacks = this.filters.get(hookName)!;

    if (
      callbacks.find(
        (c) => c.namespace === namespace && c.callback === callback,
      )
    ) {
      return;
    }

    callbacks.push({ namespace, callback, priority });
    callbacks.sort((a, b) => a.priority - b.priority);

    this.notify(hookName);
  }

  /**
   * Removes a filter callback registration.
   */
  removeFilter(hookName: string, namespace: string): void {
    const callbacks = this.filters.get(hookName);

    if (!callbacks) {
      return;
    }

    const filtered = callbacks.filter((item) => item.namespace !== namespace);

    if (filtered.length === callbacks.length) {
      return;
    }

    if (filtered.length === 0) {
      this.filters.delete(hookName);
    } else {
      this.filters.set(hookName, filtered);
    }

    this.notify(hookName);
  }

  /**
   * Applies a chain of filters to a value.
   */
  doFilter(hookName: string, value: any, ...args: any[]): any {
    const callbacks = this.filters.get(hookName);

    if (!callbacks) {
      return value;
    }

    let result = value;

    // Use a snapshot to prevent registration changes during execution
    // from affecting the current filter cycle.
    [...callbacks].forEach((item) => {
      try {
        const transformed = item.callback(result, ...args);

        if (transformed !== undefined) {
          result = transformed;
        }
      } catch (error) {
        console.error(
          `Error in filter hook "${hookName}" for namespace "${item.namespace}":`,
          error,
        );
      }
    });

    return result;
  }

  /**
   * Compatibility alias for doFilter.
   */
  applyFilters(hookName: string, value: any, ...args: any[]): any {
    return this.doFilter(hookName, value, ...args);
  }

  /**
   * Subscribes to changes in a specific filter hook.
   *
   * @returns Unsubscribe callback.
   */
  subscribe(hookName: string, callback: () => void): () => void {
    if (!this.listeners.has(hookName)) {
      this.listeners.set(hookName, new Set());
    }

    const listeners = this.listeners.get(hookName)!;

    listeners.add(callback);

    return () => {
      listeners.delete(callback);

      if (listeners.size === 0) {
        this.listeners.delete(hookName);
      }
    };
  }

  /**
   * Notifies subscribers when registered filters change.
   */
  private notify(hookName: string): void {
    this.listeners.get(hookName)?.forEach((callback) => {
      try {
        callback();
      } catch (error) {
        console.error(
          `Error notifying filter listeners for "${hookName}":`,
          error,
        );
      }
    });
  }
}
