import { ImageResponse } from "next/og";
import { site } from "@/lib/site";

export const alt = `${site.name} — premium web hosting and domains`;
export const size = { width: 1200, height: 630 };
export const contentType = "image/png";

export default function OgImage() {
  return new ImageResponse(
    (
      <div
        style={{
          width: "100%",
          height: "100%",
          display: "flex",
          flexDirection: "column",
          justifyContent: "space-between",
          padding: 72,
          background: "radial-gradient(circle at 70% 40%, #14204a 0%, #04050a 60%)",
          color: "#eef1f7",
          fontFamily: "sans-serif",
        }}
      >
        <div style={{ fontSize: 30, letterSpacing: 6, textTransform: "uppercase", color: "#8d95a8" }}>{site.name}</div>
        <div style={{ display: "flex", flexDirection: "column", fontSize: 92, fontWeight: 700, lineHeight: 1, letterSpacing: -4 }}>
          <span>Host at the speed</span>
          <span style={{ color: "#5be7ff" }}>of ambition.</span>
        </div>
        <div style={{ fontSize: 28, color: "#8d95a8" }}>Hosting · WordPress · Business · Domains</div>
      </div>
    ),
    size,
  );
}
