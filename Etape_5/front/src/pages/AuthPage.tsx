"use client"

import { useState } from "react"
import { useForm } from "react-hook-form"
import { zodResolver } from "@hookform/resolvers/zod"
import { z } from "zod"
import { useNavigate } from "react-router-dom"

import {
  Form,
  FormControl,
  FormField,
  FormItem,
  FormLabel,
  FormMessage,
} from "@/components/ui/form"
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Button } from "@/components/ui/button"

import { useAuth } from "@/context/AuthContext"
import apiClient from "@/api/api"
import { useEffect } from "react"


const formSchema = z.object({
  username: z.string().min(3, { message: "Nom d'utilisateur requis" }).max(20).regex(/^[a-zA-Z0-9_]+$/, {
    message: "Caractères autorisés : lettres, chiffres, underscore",
  }),
  password: z.string().min(6, { message: "Minimum 6 caractères" }),
})

export default function AuthPage() {
  const [isLoginMode, setIsLoginMode] = useState(true)
  const navigate = useNavigate()
  const { user, login } = useAuth()

    useEffect(() => {
    if (user) {
      navigate("/dashboard", { replace: true })
    }
  }, [user, navigate])

  const form = useForm<z.infer<typeof formSchema>>({
    resolver: zodResolver(formSchema),
    defaultValues: {
      username: "",
      password: "",
    },
  })

  const onSubmit = async (values: z.infer<typeof formSchema>) => {
    if (isLoginMode) {
      login(values)
        .then(() => navigate("/dashboard"))
        .catch(() => {
          form.setError("username", { message: "Identifiants incorrects" })
          form.setError("password", { message: "" })
        })
    } else {
      try {
        await apiClient.register(values)
        setIsLoginMode(true)
      } catch (error) {
        console.error("Erreur d'inscription:", error)
        form.setError("username", { message: "Nom déjà utilisé ?" })
      }
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-background px-4">
      <Card className="w-full max-w-sm">
        <CardHeader>
          <CardTitle>{isLoginMode ? "Connexion" : "Inscription"}</CardTitle>
          <CardDescription>
            {isLoginMode
              ? "Entrez vos identifiants pour accéder à votre compte"
              : "Créez un compte pour commencer"}
          </CardDescription>
        </CardHeader>
        <CardContent>
          <Form {...form}>
            <form onSubmit={form.handleSubmit(onSubmit)} className="flex flex-col gap-6">
              <FormField
                control={form.control}
                name="username"
                render={({ field }) => (
                  <FormItem>
                    <FormLabel htmlFor="username">Nom d'utilisateur</FormLabel>
                    <FormControl>
                      <Input
                        id="username"
                        placeholder="ex: Jean"
                        type="text"
                        {...field}
                      />
                    </FormControl>
                    <FormMessage />
                  </FormItem>
                )}
              />
              <FormField
                control={form.control}
                name="password"
                render={({ field }) => (
                  <FormItem>
                    <div className="flex items-center">
                      <FormLabel htmlFor="password">Mot de passe</FormLabel>
                      {isLoginMode && (
                        <a
                          href="#"
                          className="ml-auto text-sm underline-offset-4 hover:underline"
                        >
                          Mot de passe oublié ?
                        </a>
                      )}
                    </div>
                    <FormControl>
                      <Input
                        id="password"
                        type="password"
                        placeholder="••••••••"
                        {...field}
                      />
                    </FormControl>
                    <FormMessage />
                  </FormItem>
                )}
              />
              <Button type="submit" className="w-full">
                {isLoginMode ? "Se connecter" : "S'inscrire"}
              </Button>
            </form>
          </Form>
        </CardContent>
        <CardFooter className="flex flex-col gap-2">
          <div className="text-center text-sm">
            {isLoginMode ? "Pas encore de compte ?" : "Déjà inscrit ?"}{" "}
            <button
              onClick={() => setIsLoginMode(!isLoginMode)}
              className="underline underline-offset-4"
            >
              {isLoginMode ? "Créer un compte" : "Se connecter"}
            </button>
          </div>
        </CardFooter>
      </Card>
    </div>
  )
}
