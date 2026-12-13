/**
 * Info button with a short explanation (U-85). Unlike the Radix tooltip (T-09) it also opens on tap: the mouse opens it
 * on hover, the keyboard on focus, touch and pen toggle it with a tap; a tap outside closes it. The text is the
 * accessible description of the button, so screen readers read it without opening.
 */
import { Info } from 'lucide-react';
import type { KeyboardEvent, PointerEvent, RefObject } from 'react';
import { useCallback, useEffect, useId, useRef, useState } from 'react';

interface InfoTipProps {
  label: string;
  text: string;
}

export function InfoTip({ label, text }: InfoTipProps) {
  const id = useId();
  const root = useRef<HTMLSpanElement>(null);
  const { open, handlers } = useOpenOnHoverFocusOrTap();
  useCloseOnPointerOutside(root, open, handlers.close);
  return (
    <span className="info-tip" ref={root}>
      <button
        type="button"
        className="info-tip-button"
        aria-label={label}
        aria-describedby={id}
        aria-expanded={open}
        onPointerEnter={handlers.onPointerEnter}
        onPointerLeave={handlers.onPointerLeave}
        onPointerDown={handlers.onPointerDown}
        onFocus={handlers.onFocus}
        onBlur={handlers.onBlur}
        onClick={handlers.onClick}
        onKeyDown={handlers.onKeyDown}
      >
        <Info size={14} aria-hidden="true" focusable="false" />
      </button>
      <span id={id} role="tooltip" className="info-tip-content" hidden={!open}>
        {text}
      </span>
    </span>
  );
}

function useOpenOnHoverFocusOrTap() {
  const [open, setOpen] = useState(false);
  const close = useCallback(() => setOpen(false), []);
  // Set by a pointer press, so that the focus of that press does not open, and the click after it decides instead.
  const pressedWith = useRef<string | null>(null);
  // Opened by keyboard focus: stays open while the focus is there, even when the mouse passes over and leaves.
  const keyboardFocus = useRef(false);
  const handlers = {
    close,
    onPointerEnter: (event: PointerEvent) => {
      if (event.pointerType === 'mouse') setOpen(true);
    },
    onPointerLeave: (event: PointerEvent) => {
      if (event.pointerType === 'mouse' && !keyboardFocus.current) setOpen(false);
    },
    onPointerDown: (event: PointerEvent) => {
      pressedWith.current = event.pointerType;
    },
    onFocus: () => {
      if (pressedWith.current !== null) return;
      keyboardFocus.current = true;
      setOpen(true);
    },
    onBlur: () => {
      pressedWith.current = null;
      keyboardFocus.current = false;
      setOpen(false);
    },
    // Escape hides the text without moving pointer or focus (WCAG 1.4.13).
    onKeyDown: (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false);
    },
    onClick: () => {
      const by = pressedWith.current;
      pressedWith.current = null;
      // The mouse already opened it on hover; touch, pen and keyboard (Enter, Space) toggle.
      if (by !== 'mouse') setOpen((was) => !was);
    },
  };
  return { open, handlers };
}

/** Closes on a press anywhere on the page outside the element, also outside the shadow root (host page). */
function useCloseOnPointerOutside(root: RefObject<HTMLElement | null>, open: boolean, close: () => void) {
  useEffect(() => {
    const element = root.current;
    if (!open || element === null) return undefined;
    const page = element.ownerDocument;
    // composedPath, because inside the shadow root the target is retargeted to the host.
    const closeOutside = (event: Event) => {
      if (!event.composedPath().includes(element)) close();
    };
    page.addEventListener('pointerdown', closeOutside);
    return () => page.removeEventListener('pointerdown', closeOutside);
  }, [root, open, close]);
}
