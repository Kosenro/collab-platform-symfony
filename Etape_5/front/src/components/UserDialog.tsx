import React, { useEffect, useState, useRef } from "react";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Label } from "@/components/ui/label";
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import apiClient from "@/api/api";
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from "@/components/ui/tabs";
import { useAuth } from "@/context/AuthContext";
import ProfileEditAdmin from "./ProfileEditAdmin";
type Address = {
  id: number;
  street: string;
  postalCode: string;
  city: string;
  country: string;
  creationDate?: string | null;
  updatedDate?: string | null;
};

type UserDialogProps = {
  user: { id: number; username: string; role?: string };
  open: boolean;
  onOpenChange: (open: boolean) => void;
};

const CARD_WIDTH = 320;
const CARD_MARGIN_RIGHT = 16;

export function UserDialog({ user, open, onOpenChange }: UserDialogProps) {
  const [addresses, setAddresses] = useState<Address[]>([]);
  const [carouselIndex, setCarouselIndex] = useState(0);
  const containerRef = useRef<HTMLDivElement>(null);
  const [visibleCardsCount, setVisibleCardsCount] = useState(1);
  const { user: currentUser } = useAuth();
  const isAdmin = currentUser?.role === "ROLE_ADMIN" || false;

  useEffect(() => {
    if (open) {
      apiClient
        .getUserAddresses(user.id)
        .then((data) => {
          setAddresses(data);
          setCarouselIndex(0);
        })
        .catch(() => setAddresses([]));
    }
  }, [open, user.id]);

  useEffect(() => {
    if (!containerRef.current) return;

    const handleResize = () => {
      const containerWidth = containerRef.current?.offsetWidth || 0;
      const cardTotalWidth = CARD_WIDTH + CARD_MARGIN_RIGHT;
      const visibleCount = Math.floor(containerWidth / cardTotalWidth) || 1;
      setVisibleCardsCount(visibleCount);

      const maxIndex = Math.max(0, addresses.length - visibleCount);
      if (carouselIndex > maxIndex) {
        setCarouselIndex(maxIndex);
      }
    };

    handleResize();

    const resizeObserver = new ResizeObserver(handleResize);
    resizeObserver.observe(containerRef.current);

    return () => {
      resizeObserver.disconnect();
    };
  }, [addresses.length, carouselIndex]);

  const maxIndex = Math.max(0, addresses.length - visibleCardsCount);

  const prev = () => {
    setCarouselIndex((i) => Math.max(i - visibleCardsCount, 0));
  };
  const next = () => {
    setCarouselIndex((i) => Math.min(i + visibleCardsCount, maxIndex));
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-[700px]">
        <DialogHeader>
          <DialogTitle>Profil de {user.username}</DialogTitle>
          <DialogDescription>
            Informations utilisateur détaillées
          </DialogDescription>
        </DialogHeader>

        <Tabs defaultValue="infos" className="w-full mt-4">
          <TabsList className="grid w-full grid-cols-2">
            <TabsTrigger value="infos">Informations</TabsTrigger>
            {isAdmin && <TabsTrigger value="admin">Admin</TabsTrigger>}
          </TabsList>

          <TabsContent value="infos">
            <div className="mb-6">
              <div>
                <Label>Nom d'utilisateur</Label>
                <p className="pl-1">{user.username}</p>
              </div>
              <div>
                <Label>Rôle</Label>
                <p className="pl-1">{user.role || "Non défini"}</p>
              </div>
            </div>

            <div>
              <h3 className="text-lg font-semibold mb-2">Adresses</h3>
              {addresses.length === 0 && <p>Aucune adresse disponible</p>}

              {addresses.length > 0 && (
                <div className="relative flex items-center">
                  <button
                    onClick={prev}
                    disabled={carouselIndex === 0}
                    className="p-2 disabled:opacity-30 z-20 bg-white rounded-full shadow"
                    aria-label="Adresse précédente"
                  >
                    <svg
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke="currentColor"
                      className="w-6 h-6"
                    >
                      <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M15 19l-7-7 7-7"
                      />
                    </svg>
                  </button>

                  <div
                    ref={containerRef}
                    className="overflow-hidden flex-1 relative"
                    style={{
                      maxWidth: "100%",
                      width: `calc(${CARD_WIDTH}px + ${(CARD_WIDTH + CARD_MARGIN_RIGHT) / 2}px)`,
                      maskImage: `linear-gradient(to right, black 75%, transparent 100%)`,
                      WebkitMaskImage: `linear-gradient(to right, black 75%, transparent 100%)`,
                    }}
                  >
                    <div
                      className="flex transition-transform duration-300 ease-in-out"
                      style={{
                        transform: `translateX(-${
                          carouselIndex * (CARD_WIDTH + CARD_MARGIN_RIGHT)
                        }px)`,
                      }}
                    >
                      {addresses.map((addr) => (
                        <Card
                          key={addr.id}
                          className="min-w-[300px] max-w-sm flex-shrink-0 mr-4"
                          style={{ width: `${CARD_WIDTH}px` }}
                        >
                          <CardHeader>
                            <CardTitle>Adresse #{addr.id}</CardTitle>
                          </CardHeader>
                          <CardContent>
                            <p>
                              <strong>Rue :</strong> {addr.street}
                            </p>
                            <p>
                              <strong>Code postal :</strong> {addr.postalCode}
                            </p>
                            <p>
                              <strong>Ville :</strong> {addr.city}
                            </p>
                            <p>
                              <strong>Pays :</strong> {addr.country}
                            </p>
                          </CardContent>
                        </Card>
                      ))}
                    </div>
                  </div>

                  <button
                    onClick={next}
                    disabled={carouselIndex >= maxIndex}
                    className="p-2 disabled:opacity-30 z-20 bg-white rounded-full shadow"
                    aria-label="Adresse suivante"
                  >
                    <svg
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke="currentColor"
                      className="w-6 h-6"
                    >
                      <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M9 5l7 7-7 7"
                      />
                    </svg>
                  </button>
                </div>
              )}
            </div>
          </TabsContent>
          {isAdmin && (
            <TabsContent value="admin">
              <ProfileEditAdmin profileUser={user} />
            </TabsContent>
          )}
        </Tabs>

        <DialogFooter className="mt-6">
          <DialogClose asChild>
            <Button variant="neutral">Fermer</Button>
          </DialogClose>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
