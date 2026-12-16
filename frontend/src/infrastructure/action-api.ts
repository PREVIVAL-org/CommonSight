/**
 * Calls `api/action.php` (REQUIREMENTS X-03 to X-06, X-08): the state of an action for an item (GET, at most 10 s), its
 * preview (GET) and carrying it out (POST with only the reference to the item).
 */
import type { ActionErrorAnswer, ActionPreviewAnswer, ActionRef, ActionResult, Msg } from '../contract/types';
import { HttpStatusError } from './response-errors';
import type { FetchFn } from './status-api';
import type { Timer } from './timer';

export type ActionStateResult =
  { state: 'available' } | { state: 'done'; result: ActionResult } | { state: 'unavailable' };

export type ActionError = ActionErrorAnswer['error'];

export type ActionRunResult =
  { ok: true; result: ActionResult } | { ok: false; error: ActionError; message: Msg | null };

export interface ActionApi {
  /** Rejects on an error answer or after 10 s without one. */
  state(ref: ActionRef): Promise<ActionStateResult>;
  /** Rejects on an error answer. */
  preview(ref: ActionRef): Promise<ActionPreviewAnswer>;
  /** Never rejects: a failure is a result. */
  run(ref: ActionRef): Promise<ActionRunResult>;
}

/** Time limit of asking the state (X-03.AC02). */
export const ACTION_STATE_TIMEOUT_MS = 10_000;

const ERRORS: readonly ActionError[] = ['gone', 'unknown', 'invalid', 'refused', 'failed'];

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}

function isMsg(value: unknown): value is Msg {
  return isRecord(value) && typeof value.key === 'string';
}

/** The parts of a done answer; a link that is not http(s) is left out, as the server never sends one. */
function resultOf(body: Record<string, unknown>): ActionResult {
  const link = body.resultLink;
  return {
    confirmationMessage: isMsg(body.confirmationMessage) ? body.confirmationMessage : null,
    resultLink: typeof link === 'string' && /^https?:\/\//i.test(link) ? link : null,
    linkText: isMsg(body.linkText) ? body.linkText : null,
  };
}

function stateOf(body: unknown, url: string): ActionStateResult {
  if (isRecord(body) && body.state === 'done') return { state: 'done', result: resultOf(body) };
  if (isRecord(body) && (body.state === 'available' || body.state === 'unavailable'))
    return { state: body.state };
  throw new HttpStatusError(url, 200);
}

export class HttpActionApi implements ActionApi {
  constructor(
    private readonly baseUrl: string,
    private readonly fetchFn: FetchFn,
    private readonly timer: Timer,
  ) {}

  async state(ref: ActionRef): Promise<ActionStateResult> {
    const url = this.queryUrl('state', ref);
    const controller = new AbortController();
    const cancel = this.timer.after(ACTION_STATE_TIMEOUT_MS, () => controller.abort());
    try {
      const response = await this.fetchFn(url, { signal: controller.signal, credentials: 'same-origin' });
      if (!response.ok) throw new HttpStatusError(url, response.status);
      return stateOf(await response.json(), url);
    } finally {
      cancel();
    }
  }

  async preview(ref: ActionRef): Promise<ActionPreviewAnswer> {
    const url = this.queryUrl('preview', ref);
    const response = await this.fetchFn(url, { credentials: 'same-origin' });
    if (!response.ok) throw new HttpStatusError(url, response.status);
    const body: unknown = await response.json();
    if (!isRecord(body) || typeof body.title !== 'string' || !Array.isArray(body.lines)) {
      throw new HttpStatusError(url, response.status);
    }
    return {
      title: body.title,
      lines: body.lines.filter((line): line is string => typeof line === 'string'),
      ...(body.runnable === false ? { runnable: false as const } : {}),
    };
  }

  async run(ref: ActionRef): Promise<ActionRunResult> {
    try {
      const response = await this.fetchFn(`${this.baseUrl}api/action.php`, {
        method: 'POST',
        body: JSON.stringify(ref),
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
      });
      const body: unknown = await response.json().catch(() => null);
      if (response.ok && isRecord(body) && body.state === 'done') return { ok: true, result: resultOf(body) };
      const error =
        isRecord(body) && ERRORS.includes(body.error as ActionError) ? (body.error as ActionError) : 'failed';
      return { ok: false, error, message: isRecord(body) && isMsg(body.message) ? body.message : null };
    } catch {
      return { ok: false, error: 'failed', message: null };
    }
  }

  private queryUrl(op: 'state' | 'preview', ref: ActionRef): string {
    const query = new URLSearchParams({
      op,
      action: ref.action,
      layer: ref.layer,
      scope: ref.scope,
      item: ref.item,
    });
    return `${this.baseUrl}api/action.php?${query.toString()}`;
  }
}
