import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { jsonHeaders } from '@/Composables/apiRequest';

import { createLiveTransport, liveUpdatesHeld, onLiveUpdate } from '../inertiaLive';

function fakeEcho(status = 'connecting') {
  let deliver: (payload: unknown) => void = () => {};
  let connection: (status: string) => void = () => {};
  const channel = {
    listen: vi.fn((_: string, handler: typeof deliver) => {
      deliver = handler;
    }),
    stopListening: vi.fn(),
    error: vi.fn(),
  };
  const echo = {
    private: vi.fn(() => channel),
    leaveChannel: vi.fn(),
    socketId: () => '1.2',
    connector: {
      connectionStatus: () => status,
      onConnectionChange: (callback: typeof connection) => {
        connection = callback;

        return () => {};
      },
    },
  };

  return {
    echo,
    load: async () => ({ initEcho: () => echo }) as never,
    deliver: (payload: unknown) => deliver(payload),
    connection: (status: string) => connection(status),
  };
}

const meeting = { type: 'private', name: 'records.meeting.1' };
const payload = { actor: { id: '7', name: 'Ona' }, at: '2026-12-26T10:00:00+02:00' };

describe('live transport', () => {
  beforeEach(() => vi.useFakeTimers());
  afterEach(() => {
    document.body.innerHTML = '';
    vi.runOnlyPendingTimers();
    vi.useRealTimers();
  });

  it('refreshes at once when the reader is not busy', async () => {
    const fake = fakeEcho();
    const refresh = vi.fn();
    const heard = vi.fn();
    const stop = onLiveUpdate(heard);
    const leave = createLiveTransport(fake.load).subscribe(meeting, 'record.updated', refresh);
    await vi.advanceTimersByTimeAsync(0);

    fake.deliver(payload);

    expect(refresh).toHaveBeenCalledOnce();
    expect(heard).toHaveBeenCalledWith({
      channel: 'records.meeting.1',
      deleted: false,
      ...payload,
    });
    leave();
    expect(fake.echo.leaveChannel).toHaveBeenCalledWith('private-records.meeting.1');
    stop();
  });

  it.each([
    ['a dialog is open', '<div role="dialog" data-state="open"></div>', () => {}],
    [
      'someone is typing',
      '<textarea></textarea>',
      () => document.querySelector('textarea')!.focus(),
    ],
  ])('holds repeated updates while %s, then refreshes once', async (_, html, act) => {
    const fake = fakeEcho();
    const refresh = vi.fn();
    const heard = vi.fn();
    const stop = onLiveUpdate(heard);
    const leave = createLiveTransport(fake.load).subscribe(meeting, 'record.updated', refresh);
    await vi.advanceTimersByTimeAsync(0);
    document.body.innerHTML = html;
    act();

    fake.deliver(payload);
    fake.deliver(payload);
    await vi.advanceTimersByTimeAsync(5000);

    expect(refresh).not.toHaveBeenCalled();
    expect(heard).toHaveBeenCalledTimes(2);
    expect(liveUpdatesHeld.value).toBe(true);

    document.body.innerHTML = '';
    await vi.advanceTimersByTimeAsync(500);

    expect(refresh).toHaveBeenCalledOnce();
    expect(liveUpdatesHeld.value).toBe(false);
    leave();
    stop();
  });

  it('reports a deleted record without refreshing it', async () => {
    const fake = fakeEcho();
    const refresh = vi.fn();
    const heard = vi.fn();
    const stop = onLiveUpdate(heard);
    createLiveTransport(fake.load).subscribe(meeting, 'record.updated', refresh);
    await vi.advanceTimersByTimeAsync(0);

    fake.deliver({ ...payload, deleted: true });

    expect(heard).toHaveBeenCalledWith(expect.objectContaining({ deleted: true }));
    expect(refresh).not.toHaveBeenCalled();
    stop();
  });

  async function watchStatus(fake: ReturnType<typeof fakeEcho>) {
    const status = vi.fn();
    const transport = createLiveTransport(fake.load);
    transport.onStatusChange?.(status);
    const leave = transport.subscribe(meeting, 'record.updated', vi.fn());
    await vi.advanceTimersByTimeAsync(0);

    return { seen: () => status.mock.calls.flat(), leave };
  }

  it('tells Inertia about a connection opened on an earlier page, so the first reconnect refreshes', async () => {
    const fake = fakeEcho('connected');
    const { seen, leave } = await watchStatus(fake);
    fake.connection('disconnected');
    fake.connection('connected');
    expect(seen()).toEqual([true, false, true]);
    leave();
  });

  it('passes the first connection on at once, and holds only a reconnect', async () => {
    const fake = fakeEcho();
    const { seen, leave } = await watchStatus(fake);
    document.body.innerHTML = '<div role="dialog" data-state="open"></div>';

    fake.connection('connected');
    expect(seen()).toEqual([true]);
    fake.connection('disconnected');
    fake.connection('connected');
    expect(seen()).toEqual([true, false]);

    document.body.innerHTML = '';
    await vi.advanceTimersByTimeAsync(500);
    expect(seen()).toEqual([true, false, true]);
    leave();
  });

  it('does not refresh a deleted record after a reconnect', async () => {
    const fake = fakeEcho('connected');
    const { seen, leave } = await watchStatus(fake);
    fake.deliver({ ...payload, deleted: true });
    fake.connection('disconnected');
    fake.connection('connected');
    expect(seen()).toEqual([true, false]);
    leave();
  });

  it.each([
    ['an open popover', '<div role="dialog" data-state="open" data-slot="popover-content"></div>'],
    ['a focused search field', '<input type="search">'],
  ])('does not wait for %s', async (_, html) => {
    const fake = fakeEcho();
    const refresh = vi.fn();
    const leave = createLiveTransport(fake.load).subscribe(meeting, 'record.updated', refresh);
    await vi.advanceTimersByTimeAsync(0);
    document.body.innerHTML = html;
    document.querySelector('input')?.focus();

    fake.deliver(payload);
    expect(refresh).toHaveBeenCalledOnce();
    leave();
  });

  it('sends the socket id with API requests, so the tab does not hear its own save', async () => {
    const leave = createLiveTransport(fakeEcho().load).subscribe(
      meeting,
      'record.updated',
      vi.fn(),
    );
    await vi.advanceTimersByTimeAsync(0);
    expect(jsonHeaders(false)).toMatchObject({ 'X-Socket-ID': '1.2' });
    leave();
    expect(jsonHeaders(false)).not.toHaveProperty('X-Socket-ID');
  });

  it('never subscribes when the page was left before Echo loaded', async () => {
    const fake = fakeEcho();
    createLiveTransport(fake.load).subscribe(meeting, 'record.updated', vi.fn())();
    await vi.advanceTimersByTimeAsync(0);
    expect(fake.echo.private).not.toHaveBeenCalled();
  });
});
