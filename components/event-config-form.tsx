"use client";

import React from "react"

import { useState } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { toast } from "sonner";

const CATEGORIES = [
  "Online Workshop",
  "Hackathon",
  "Conference",
  "One-day Workshop",
];

export function EventConfigForm({ onCreated }: { onCreated?: () => void }) {
  const [loading, setLoading] = useState(false);
  const [form, setForm] = useState({
    registrationStartDate: "",
    registrationEndDate: "",
    eventDate: "",
    eventName: "",
    category: "",
  });

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setLoading(true);
    try {
      const res = await fetch("/api/events", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(form),
      });
      const data = await res.json();
      if (!res.ok) {
        toast.error(data.error);
        return;
      }
      toast.success(`Event "${data.eventName}" created successfully.`);
      setForm({
        registrationStartDate: "",
        registrationEndDate: "",
        eventDate: "",
        eventName: "",
        category: "",
      });
      onCreated?.();
    } catch {
      toast.error("Something went wrong.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>Create Event</CardTitle>
        <CardDescription>
          Configure a new event with its registration window and details.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form onSubmit={handleSubmit} className="flex flex-col gap-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="regStart">Registration Start Date</Label>
              <Input
                id="regStart"
                type="date"
                required
                value={form.registrationStartDate}
                onChange={(e) =>
                  setForm((p) => ({
                    ...p,
                    registrationStartDate: e.target.value,
                  }))
                }
              />
            </div>
            <div className="flex flex-col gap-1.5">
              <Label htmlFor="regEnd">Registration End Date</Label>
              <Input
                id="regEnd"
                type="date"
                required
                value={form.registrationEndDate}
                onChange={(e) =>
                  setForm((p) => ({
                    ...p,
                    registrationEndDate: e.target.value,
                  }))
                }
              />
            </div>
          </div>
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="eventDate">Event Date</Label>
            <Input
              id="eventDate"
              type="date"
              required
              value={form.eventDate}
              onChange={(e) =>
                setForm((p) => ({ ...p, eventDate: e.target.value }))
              }
            />
          </div>
          <div className="flex flex-col gap-1.5">
            <Label htmlFor="eventName">Event Name</Label>
            <Input
              id="eventName"
              required
              placeholder="e.g. React Workshop 2026"
              value={form.eventName}
              onChange={(e) =>
                setForm((p) => ({ ...p, eventName: e.target.value }))
              }
            />
          </div>
          <div className="flex flex-col gap-1.5">
            <Label>Category</Label>
            <Select
              value={form.category}
              onValueChange={(v) => setForm((p) => ({ ...p, category: v }))}
            >
              <SelectTrigger>
                <SelectValue placeholder="Select a category" />
              </SelectTrigger>
              <SelectContent>
                {CATEGORIES.map((c) => (
                  <SelectItem key={c} value={c}>
                    {c}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          </div>
          <Button type="submit" disabled={loading} className="mt-2">
            {loading ? "Creating..." : "Create Event"}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
