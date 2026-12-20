/**
 * The calls of api/action.php (X-03, X-05): state with a time limit of 10 s, carrying out as POST with only the
 * reference to the item.
 */
import { describe, expect, it } from 'vitest';
import { HttpActionApi } from '../../src/infrastructure/action-api';
import type { ActionRef } from '../../src/contract/types';
import { ManualTimer } from '../support/doubles';
import { W1 } from '../support/actions';

const REF: ActionRef = { action: 'note', layer: 'warnings', scope: 'AT', item: W1 };

function json(status: number, body: unknown): Response {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

describe('HttpActionApi', () => {
  it('asks the state with GET and the reference in the query', async () => {
    const requests: { url: string; init?: RequestInit }[] = [];
    const api = new HttpActionApi(
      'https://lz.example/',
      (url, init) => {
        requests.push({ url, init });
        return Promise.resolve(
          json(200, {
            state: 'done',
            resultLink: 'https://forum.example/thread/1',
            linkText: { key: 'integration.test-actions.note.open' },
          }),
        );
      },
      new ManualTimer(),
    );

    await expect(api.state(REF)).resolves.toEqual({
      state: 'done',
      result: {
        confirmationMessage: null,
        resultLink: 'https://forum.example/thread/1',
        linkText: { key: 'integration.test-actions.note.open' },
      },
    });
    const url = new URL(requests[0]!.url);
    expect(url.pathname).toBe('/api/action.php');
    expect(Object.fromEntries(url.searchParams)).toEqual({
      op: 'state',
      action: 'note',
      layer: 'warnings',
      scope: 'AT',
      item: W1,
    });
    expect(requests[0]!.init?.credentials).toBe('same-origin');
  });

  it('X-03.AC02.TC03 an error answer rejects the state', async () => {
    const api = new HttpActionApi(
      'https://lz.example/',
      () => Promise.resolve(json(500, {})),
      new ManualTimer(),
    );
    await expect(api.state(REF)).rejects.toThrow();
  });

  it('X-03.AC02.TC04 aborts the state after 10 s without an answer', async () => {
    const timer = new ManualTimer();
    let signal: AbortSignal | undefined;
    const api = new HttpActionApi(
      'https://lz.example/',
      (_url, init) => {
        signal = init?.signal ?? undefined;
        return new Promise((_resolve, reject) =>
          signal?.addEventListener('abort', () => reject(new Error('aborted'))),
        );
      },
      timer,
    );

    const answer = api.state(REF);
    expect(timer.timeoutDelays).toEqual([10_000]);
    expect(signal?.aborted).toBe(false);
    timer.flushTimeouts();
    expect(signal?.aborted).toBe(true);
    await expect(answer).rejects.toThrow();
  });

  it('X-05.AC06 carries out with POST and only the reference', async () => {
    const requests: { url: string; init?: RequestInit }[] = [];
    const api = new HttpActionApi(
      'https://lz.example/',
      (url, init) => {
        requests.push({ url, init });
        return Promise.resolve(json(200, { state: 'done', confirmationMessage: { key: 'x.y' } }));
      },
      new ManualTimer(),
    );

    await expect(api.run(REF)).resolves.toEqual({
      ok: true,
      result: { confirmationMessage: { key: 'x.y' }, resultLink: null, linkText: null },
    });
    expect(requests[0]!.url).toBe('https://lz.example/api/action.php');
    expect(requests[0]!.init?.method).toBe('POST');
    expect(JSON.parse(String(requests[0]!.init?.body))).toEqual({ ...REF });
  });

  it.each([
    [404, { error: 'gone' }, 'gone'],
    [429, { error: 'limit' }, 'failed'],
    [502, { error: 'failed' }, 'failed'],
    [403, { error: 'refused', message: { key: 'integration.x.refused' } }, 'refused'],
    [500, {}, 'failed'],
  ] as const)('turns HTTP %i into the error %s', async (status, body, error) => {
    const api = new HttpActionApi(
      'https://lz.example/',
      () => Promise.resolve(json(status, body)),
      new ManualTimer(),
    );
    const result = await api.run(REF);
    expect(result.ok).toBe(false);
    if (!result.ok) expect(result.error).toBe(error);
  });

  it('a network failure while carrying out is "failed"', async () => {
    const api = new HttpActionApi(
      'https://lz.example/',
      () => Promise.reject(new Error('offline')),
      new ManualTimer(),
    );
    await expect(api.run(REF)).resolves.toEqual({ ok: false, error: 'failed', message: null });
  });

  it('leaves out a result link that is not http(s)', async () => {
    const api = new HttpActionApi(
      'https://lz.example/',
      () => Promise.resolve(json(200, { state: 'done', resultLink: 'javascript:alert(1)' })),
      new ManualTimer(),
    );

    await expect(api.state(REF)).resolves.toEqual({
      state: 'done',
      result: { confirmationMessage: null, resultLink: null, linkText: null },
    });
  });

  it('X-04.AC11 reads that a preview has nothing to carry out', async () => {
    const api = new HttpActionApi(
      'https://lz.example/',
      () => Promise.resolve(json(200, { title: 'Kein Plugin verfügbar', lines: [], runnable: false })),
      new ManualTimer(),
    );

    await expect(api.preview(REF)).resolves.toEqual({
      title: 'Kein Plugin verfügbar',
      lines: [],
      runnable: false,
    });
  });

  it('X-10.AC01.TC01 asks the states of several items with one POST', async () => {
    const requests: { url: string; init?: RequestInit }[] = [];
    const api = new HttpActionApi(
      'https://lz.example/',
      (url, init) => {
        requests.push({ url, init });
        return Promise.resolve(
          json(200, {
            states: {
              a: { state: 'available' },
              b: { state: 'done', resultLink: 'https://forum.example/thread/2' },
              c: { state: 'unavailable' },
            },
          }),
        );
      },
      new ManualTimer(),
    );

    await expect(
      api.states({ action: 'note', layer: 'warnings', scope: 'AT', items: ['a', 'b', 'c', 'd'] }),
    ).resolves.toEqual({
      a: { state: 'available' },
      b: {
        state: 'done',
        result: { confirmationMessage: null, resultLink: 'https://forum.example/thread/2', linkText: null },
      },
      c: { state: 'unavailable' },
    });
    expect(requests).toHaveLength(1);
    expect(requests[0]!.url).toBe('https://lz.example/api/action.php');
    expect(requests[0]!.init?.method).toBe('POST');
    expect(requests[0]!.init?.credentials).toBe('same-origin');
    expect(new Headers(requests[0]!.init?.headers).get('Content-Type')).toBe('application/json');
    expect(JSON.parse(String(requests[0]!.init?.body))).toEqual({
      op: 'states',
      action: 'note',
      layer: 'warnings',
      scope: 'AT',
      items: ['a', 'b', 'c', 'd'],
    });
  });

  it('X-09.AC04.TC02 an error answer rejects the states', async () => {
    const api = new HttpActionApi(
      'https://lz.example/',
      () => Promise.resolve(json(500, {})),
      new ManualTimer(),
    );
    await expect(
      api.states({ action: 'note', layer: 'warnings', scope: 'AT', items: ['a'] }),
    ).rejects.toThrow();
  });

  it('X-09.AC04.TC03 aborts the states after 10 s without an answer', async () => {
    const timer = new ManualTimer();
    let signal: AbortSignal | undefined;
    const api = new HttpActionApi(
      'https://lz.example/',
      (_url, init) => {
        signal = init?.signal ?? undefined;
        return new Promise((_resolve, reject) =>
          signal?.addEventListener('abort', () => reject(new Error('aborted'))),
        );
      },
      timer,
    );

    const answer = api.states({ action: 'note', layer: 'warnings', scope: 'AT', items: ['a'] });
    expect(timer.timeoutDelays).toEqual([10_000]);
    timer.flushTimeouts();
    expect(signal?.aborted).toBe(true);
    await expect(answer).rejects.toThrow();
  });
});
