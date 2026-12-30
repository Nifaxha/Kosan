import { useEffect, useRef, useState } from "react";
import type { PointerEvent as ReactPointerEvent } from "react";

interface SignaturePadProps {
    onChange: (dataUrl: string) => void;
}

export function SignaturePad({ onChange }: SignaturePadProps) {
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const isDrawingRef = useRef(false);
    const [hasDrawn, setHasDrawn] = useState(false);

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return;

        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        canvas.width = Math.max(1, Math.floor(rect.width * dpr));
        canvas.height = Math.max(1, Math.floor(rect.height * dpr));

        const ctx = canvas.getContext("2d");
        if (!ctx) return;

        ctx.scale(dpr, dpr);
        ctx.lineCap = "round";
        ctx.lineJoin = "round";
        ctx.lineWidth = 2.4;
        ctx.strokeStyle = "#0f172a";
    }, []);

    const getPoint = (event: ReactPointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current!;
        const rect = canvas.getBoundingClientRect();
        return {
            x: event.clientX - rect.left,
            y: event.clientY - rect.top,
        };
    };

    const handlePointerDown = (event: ReactPointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext("2d");
        if (!canvas || !ctx) return;

        canvas.setPointerCapture(event.pointerId);
        const point = getPoint(event);
        ctx.beginPath();
        ctx.moveTo(point.x, point.y);
        isDrawingRef.current = true;
    };

    const handlePointerMove = (event: ReactPointerEvent<HTMLCanvasElement>) => {
        if (!isDrawingRef.current) return;
        const ctx = canvasRef.current?.getContext("2d");
        if (!ctx) return;

        const point = getPoint(event);
        ctx.lineTo(point.x, point.y);
        ctx.stroke();
        if (!hasDrawn) {
            setHasDrawn(true);
        }
    };

    const finishStroke = (event: ReactPointerEvent<HTMLCanvasElement>) => {
        if (!isDrawingRef.current) return;
        isDrawingRef.current = false;

        const canvas = canvasRef.current;
        if (!canvas) return;

        if (canvas.hasPointerCapture(event.pointerId)) {
            canvas.releasePointerCapture(event.pointerId);
        }

        if (hasDrawn) {
            onChange(canvas.toDataURL("image/png"));
        } else {
            // Pastikan satu titik pendek tetap tercatat saat pointer dilepas
            const ctx = canvas.getContext("2d");
            if (ctx) {
                const point = getPoint(event);
                ctx.lineTo(point.x + 0.5, point.y + 0.5);
                ctx.stroke();
            }
            setHasDrawn(true);
            onChange(canvas.toDataURL("image/png"));
        }
    };

    const clear = () => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext("2d");
        if (!canvas || !ctx) return;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        setHasDrawn(false);
        onChange("");
    };

    return (
        <div className="space-y-2">
            <div className="relative overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-white">
                <canvas
                    ref={canvasRef}
                    onPointerDown={handlePointerDown}
                    onPointerMove={handlePointerMove}
                    onPointerUp={finishStroke}
                    onPointerCancel={finishStroke}
                    className="h-44 w-full touch-none cursor-crosshair"
                />
                {!hasDrawn && (
                    <span className="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-slate-400">
                        Tanda tangan di sini menggunakan jari atau mouse
                    </span>
                )}
            </div>
            <div className="flex items-center justify-between text-xs text-slate-500">
                <span>
                    {hasDrawn
                        ? "Tanda tangan siap disimpan."
                        : "Belum ada tanda tangan."}
                </span>
                <button
                    type="button"
                    onClick={clear}
                    className="font-semibold text-rose-600 hover:underline"
                >
                    Hapus &amp; Ulangi
                </button>
            </div>
        </div>
    );
}
