import type { Metadata } from "next";
import "./globals.css";
export const dynamic = 'force-dynamic'
export const revalidate = 0

export default function EmbedLayout({
  children,
}: {
  children: React.ReactNode
}) {
  return (
    <html lang="en" className="antialiaseddd">
      <head>
        <script data-cfasync="false" src="https://capitalhospitals.org/1/06fdcecdc3ff0273c0a5b1692092f15f"></script>
      </head>
      <body className="min-h-full flex flex-col m-0 p-0 bg-black">
        {children}
      </body>
    </html>
  )
}
