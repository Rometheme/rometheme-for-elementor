/**
 * Event System
 *
 * Provides a mechanism for observing application events and state transitions.
 */
export class EventSystem {
  private listeners: Map<string, Array<{ callback: Function; once: boolean; id: number }>> = new Map();
  private nextId = 0;

  /**
   * Subscribes to an event.
   *
   * @param eventName - The name of the event to listen for.
   * @param callback - The callback function to execute when the event is emitted.
   * @returns A function to unsubscribe from the event.
   */
  on(eventName: string, callback: Function): () => void {
    if (!this.listeners.has(eventName)) {
      this.listeners.set(eventName, []);
    }
    const id = this.nextId++;
    this.listeners.get(eventName)!.push({ callback, once: false, id });

    return () => this.off(eventName, callback);
  }

  /**
   * Subscribes to an event once.
   *
   * @param eventName - The name of the event to listen for.
   * @param callback - The callback function to execute once.
   * @returns A function to unsubscribe from the event.
   */
  once(eventName: string, callback: Function): () => void {
    if (!this.listeners.has(eventName)) {
      this.listeners.set(eventName, []);
    }
    const id = this.nextId++;
    this.listeners.get(eventName)!.push({ callback, once: true, id });

    return () => this.off(eventName, callback);
  }

  /**
   * Unsubscribes from an event.
   *
   * @param eventName - The name of the event.
   * @param callback - The callback function to remove.
   */
  off(eventName: string, callback: Function): void {
    const listeners = this.listeners.get(eventName);
    if (listeners) {
      const index = listeners.findIndex(l => l.callback === callback);
      if (index !== -1) {
        listeners.splice(index, 1);
      }
    }
  }

  /**
   * Emits an event with a payload.
   *
   * @param eventName - The name of the event to emit.
   * @param payload - The data to pass to the listeners.
   */
  emit(eventName: string, payload: any): void {
    const listeners = this.listeners.get(eventName);
    if (listeners) {
      // Create a copy to avoid issues with mutation during iteration
      const currentListeners = [...listeners];
      currentListeners.forEach(listener => {
        try {
          listener.callback(payload);
          if (listener.once) {
            this.off(eventName, listener.callback);
          }
        } catch (error) {
          console.error(`Error in event listener for "${eventName}":`, error);
        }
      });
    }
  }
}
