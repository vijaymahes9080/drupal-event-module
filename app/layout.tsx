import React from "react"
import type { Metadata } from "next";
import { Inter } from "next/font/google";

import "./globals.css";
import { AppNav } from "@/components/app-nav";
import { Toaster } from "@/components/ui/sonner";

const _inter = Inter({ subsets: ["latin"] });

export const metadata: Metadata = {
  title: "Event Registration System",
  description:
    "Register for events, manage configurations, and track registrations.",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body className="font-sans antialiased">
        <AppNav />
        <main className="mx-auto max-w-4xl px-4 py-8">{children}</main>
        <Toaster />
      </body>
    </html>
  );
}
