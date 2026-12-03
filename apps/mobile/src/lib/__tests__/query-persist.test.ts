jest.mock('@react-native-async-storage/async-storage', () => ({
  __esModule: true,
  default: {
    getItem: jest.fn(async () => null),
    setItem: jest.fn(async () => undefined),
    removeItem: jest.fn(async () => undefined),
    multiRemove: jest.fn(async () => undefined),
  },
}));

import type { PersistedClient } from '@tanstack/react-query-persist-client';
import { shouldPersistQuery, trimPersistedClient } from '../query-persist';

const ok = { status: 'success', fetchStatus: 'idle' };

describe('shouldPersistQuery', () => {
  it('keeps appointment lists and categories', () => {
    expect(shouldPersistQuery({ queryKey: ['appointments', 'infinite', {}], state: ok })).toBe(true);
    expect(shouldPersistQuery({ queryKey: ['appointments', 'calendar', {}], state: ok })).toBe(true);
    expect(shouldPersistQuery({ queryKey: ['categories'], state: ok })).toBe(true);
  });

  it('drops details, conversations, history and unfinished queries', () => {
    for (const kind of ['detail', 'conversation', 'history', 'care-photos']) {
      expect(shouldPersistQuery({ queryKey: ['appointments', kind, 'x'], state: ok })).toBe(false);
    }
    expect(shouldPersistQuery({ queryKey: ['appointments', 'list', {}], state: { status: 'pending', fetchStatus: 'fetching' } })).toBe(false);
    expect(shouldPersistQuery({ queryKey: ['profile'], state: ok })).toBe(false);
  });
});

describe('trimPersistedClient', () => {
  it('keeps only the first page of infinite lists', () => {
    const client = {
      timestamp: 1,
      buster: '',
      clientState: {
        mutations: [],
        queries: [
          { queryKey: ['appointments', 'infinite', {}], queryHash: 'a', state: { data: { pages: [1, 2, 3], pageParams: [1, 2, 3] } } },
          { queryKey: ['categories'], queryHash: 'b', state: { data: [{ id: 1 }] } },
        ],
      },
    } as unknown as PersistedClient;
    const trimmed = trimPersistedClient(client);
    expect(trimmed.clientState.queries[0].state.data).toEqual({ pages: [1], pageParams: [1] });
    expect(trimmed.clientState.queries[1].state.data).toEqual([{ id: 1 }]);
  });
});
