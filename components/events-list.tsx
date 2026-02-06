"use client";

import useSWR from "swr";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Badge } from "@/components/ui/badge";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";

const fetcher = (url: string) => fetch(url).then((r) => r.json());

interface EventConfig {
  id: string;
  registrationStartDate: string;
  registrationEndDate: string;
  eventDate: string;
  eventName: string;
  category: string;
}

export function EventsList() {
  const { data: events } = useSWR<EventConfig[]>("/api/events", fetcher, {
    refreshInterval: 3000,
  });

  if (!events || events.length === 0) {
    return (
      <Card>
        <CardHeader>
          <CardTitle>Configured Events</CardTitle>
        </CardHeader>
        <CardContent>
          <p className="text-muted-foreground">
            No events configured yet. Create one above.
          </p>
        </CardContent>
      </Card>
    );
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>Configured Events</CardTitle>
        <CardDescription>{events.length} event(s) configured.</CardDescription>
      </CardHeader>
      <CardContent>
        <div className="rounded-md border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Event Name</TableHead>
                <TableHead>Category</TableHead>
                <TableHead>Event Date</TableHead>
                <TableHead>Reg. Start</TableHead>
                <TableHead>Reg. End</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {events.map((ev) => (
                <TableRow key={ev.id}>
                  <TableCell className="font-medium">{ev.eventName}</TableCell>
                  <TableCell>
                    <Badge variant="outline">{ev.category}</Badge>
                  </TableCell>
                  <TableCell>{ev.eventDate}</TableCell>
                  <TableCell>{ev.registrationStartDate}</TableCell>
                  <TableCell>{ev.registrationEndDate}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      </CardContent>
    </Card>
  );
}
