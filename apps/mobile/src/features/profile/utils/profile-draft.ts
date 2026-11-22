function sameValue(left: unknown, right: unknown): boolean {
  if (Object.is(left, right)) return true;
  if (!left || !right || typeof left !== 'object' || typeof right !== 'object') return false;
  if (Array.isArray(left) !== Array.isArray(right)) return false;
  const a = left as Record<string, unknown>;
  const b = right as Record<string, unknown>;
  const keys = Object.keys(a);
  return keys.length === Object.keys(b).length && keys.every(key => Object.prototype.hasOwnProperty.call(b, key) && sameValue(a[key], b[key]));
}

/** True when a field of `current` differs from the server snapshot (keys in `ignore` excluded). */
export function isDraftDirty<T extends object>(current: T, server: T, ignore: readonly (keyof T)[] = []): boolean {
  return (Object.keys(server) as (keyof T)[]).some(key => !ignore.includes(key) && !sameValue(current[key], server[key]));
}

/** Refresh untouched fields while preserving edits made since the previous server response. */
export class ProfileDraft<T extends object> {
  private subject: string | null = null;
  private previous: T | null = null;

  merge(subject: string, incoming: T, current: T): T {
    const next = { ...incoming };
    if (this.subject === subject && this.previous) {
      for (const key of Object.keys(incoming) as (keyof T)[]) {
        if (!sameValue(current[key], this.previous[key])) next[key] = current[key];
      }
    }
    this.subject = subject;
    this.previous = incoming;
    return next;
  }

  /**
   * The draft was just saved: `saved` becomes the reference, so the next server response replaces every
   * field left untouched since (normalised values included) instead of being taken for a user edit.
   */
  commit(subject: string, saved: T): void {
    this.subject = subject;
    this.previous = saved;
  }
}
