import { useEffect, useState } from "react"
import apiClient, { type UserDTO, type Address } from "../api/api"
import { useLocation, useNavigate } from "react-router-dom"
import { useAuth } from "@/context/AuthContext"
import { Button } from "@/components/ui/button"
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from "@/components/ui/card"
import {
  Form,
  FormControl,
  FormField,
  FormItem,
  FormLabel,
  FormMessage,
} from "@/components/ui/form"
import { Input } from "@/components/ui/input"
import { useForm } from "react-hook-form"
import { z } from "zod"
import { zodResolver } from "@hookform/resolvers/zod"
import { Toaster } from "@/components/ui/sonner"
import { toast } from "sonner"

const formSchema = z.object({
  username: z.string().min(2, { message: "Le nom doit contenir au moins 2 caractères." }),
  password: z.string().optional(),
})

type User = UserDTO

export default function ProfilePage() {
  const { state } = useLocation()
  const { user, logout } = useAuth()
  const profileUser = state?.profileUser || user

  const currentUser = user as unknown as User
  const isAdmin = currentUser?.role === "ROLE_ADMIN" || false
  const canEdit = isAdmin || currentUser?.id === profileUser.id
  const navigate = useNavigate()

  const [addresses, setAddresses] = useState<Address[]>([])
  const [editingAddress, setEditingAddress] = useState<Address | null>(null)
  const [newAddress, setNewAddress] = useState<Address>({
    id: 0,
    street: "",
    postalCode: "",
    city: "",
    country: "",
  })

  const form = useForm<z.infer<typeof formSchema>>({
    resolver: zodResolver(formSchema),
    defaultValues: {
      username: profileUser.username,
      password: "",
    },
  })

  useEffect(() => {
    fetchAddresses()
  }, [profileUser.id])

  async function fetchAddresses() {
    try {
      const data = await apiClient.getUserAddresses(profileUser.id)
      setAddresses(data)
    } catch {
      setAddresses([])
    }
  }

  async function updateUser(values: z.infer<typeof formSchema>) {
    if (!canEdit) return toast.error("Accès refusé")
    try {
      await apiClient.updateUser(profileUser.id, { username: values.username, ...(values.password ? { password: values.password } : {}) })
      toast.success("Utilisateur mis à jour, vous allez être déconnecté.")

      logout()
      navigate("/login", { replace: true })
    } catch {
      toast.error("Accès refusé")
    }
  }

  async function handleAddAddress() {
    try {
      const created = await apiClient.createAddress(newAddress)
      setAddresses([...addresses, created])
      setNewAddress({ id: 0, street: "", postalCode: "", city: "", country: "" })
      toast.success("Adresse ajoutée avec succès")

    } catch  {
      toast.error("Accès refusé")
    }
  }

  async function handleUpdateAddress(address: Address) {
    try {
      const updated = await apiClient.updateAddress(address.id, address)
      toast.success("Adresse mise à jour avec succès")
      setAddresses(addresses.map(a => (a.id === updated.id ? updated : a)))
      setEditingAddress(null)
        
    } catch {
      toast.error("Accès refusé")
    }
  }

  async function handleDeleteAddress(id: number) {
    if (!window.confirm("Confirmer suppression de cette adresse ?")) return
    try {
      await apiClient.deleteAddress(id)
      setAddresses(addresses.filter(a => a.id !== id))
        toast.success("Adresse supprimée avec succès")
    } catch  {
      toast.error("Accès refusé")
    }
  }

  async function handleDeleteUser() {
    if (!window.confirm("Êtes-vous sûr de vouloir supprimer ce compte ?")) return
    try {
      await apiClient.deleteUser(profileUser.id)
      logout()
      navigate("/login", { replace: true })
        toast.success("Au revoir " + profileUser.username + ", votre compte a été supprimé. 😔")
    } catch  {
      toast.error("Accès refusé")
    }
  }


  const goToDashboard = () => navigate("/dashboard")

  return (
      <div className="relative">
    <div className="absolute top-4 left-4">
    <Toaster />
      <Button variant="neutral" onClick={goToDashboard}>
        Retour au dashboard
      </Button>
    </div>
    <div className="max-w-3xl mx-auto space-y-8">
      <h1 className="text-3xl font-bold">Profil de {profileUser.username}</h1>

      <Card>
        <CardHeader>
          <CardTitle>Informations utilisateur</CardTitle>
        </CardHeader>
        <CardContent>
          <Form {...form}>
            <form onSubmit={form.handleSubmit(updateUser)} className="space-y-6">
              <FormField
                control={form.control}
                name="username"
                render={({ field }) => (
                  <FormItem>
                    <FormLabel>Nom d'utilisateur</FormLabel>
                    <FormControl>
                      <Input disabled={!canEdit} placeholder="nom d'utilisateur" {...field} />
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
                    <FormLabel>Nouveau mot de passe</FormLabel>
                    <FormControl>
                      <Input disabled={!canEdit} type="password" placeholder="mot de passe" {...field} />
                    </FormControl>
                    <FormMessage />
                  </FormItem>
                )}
              />
              {canEdit && <Button type="submit">Mettre à jour</Button>}
            </form>
          </Form>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Adresses</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          {addresses.map(addr =>
            editingAddress?.id === addr.id ? (
              <AddressForm
                key={addr.id}
                address={editingAddress}
                onChange={setEditingAddress}
                onCancel={() => setEditingAddress(null)}
                onSave={() => editingAddress && handleUpdateAddress(editingAddress)}
              />
            ) : (
              <div key={addr.id} className="border p-4 rounded-md">
                <p>
                  {addr.street}, {addr.postalCode} {addr.city}, {addr.country}
                </p>
                {canEdit && (
                  <div className="flex gap-2 mt-2">
                    <Button variant="default" onClick={() => setEditingAddress(addr)}>Modifier</Button>
                    <Button variant="default" onClick={() => handleDeleteAddress(addr.id)}>Supprimer</Button>
                  </div>
                )}
              </div>
            )
          )}

          {canEdit && (
            <div>
              <h3 className="text-lg font-medium mb-2">Ajouter une adresse</h3>
              <AddressForm
                address={newAddress}
                onChange={setNewAddress}
                onCancel={() => setNewAddress({ id: 0, street: "", postalCode: "", city: "", country: "" })}
                onSave={handleAddAddress}
              />
            </div>
          )}
        </CardContent>
      </Card>

      {canEdit && (
        <div className="text-right">
          <Button variant="default" className="bg-red-400" onClick={handleDeleteUser}>
            Supprimer ce compte
          </Button>
        </div>
      )}
    </div>
    </div>
  )
}

function AddressForm({
  address,
  onChange,
  onCancel,
  onSave,
}: {
  address: Address
  onChange: (addr: Address) => void
  onCancel: () => void
  onSave: () => void
}) {
  return (
    <form
      onSubmit={e => {
        e.preventDefault()
        onSave()
      }}
      className="space-y-2"
    >
      <Input
        type="text"
        placeholder="Rue"
        value={address.street}
        onChange={e => onChange({ ...address, street: e.target.value })}
        required
      />
      <Input
        type="text"
        placeholder="Code Postal"
        value={address.postalCode}
        onChange={e => onChange({ ...address, postalCode: e.target.value })}
        required
      />
      <Input
        type="text"
        placeholder="Ville"
        value={address.city}
        onChange={e => onChange({ ...address, city: e.target.value })}
        required
      />
      <Input
        type="text"
        placeholder="Pays"
        value={address.country}
        onChange={e => onChange({ ...address, country: e.target.value })}
        required
      />
      <div className="flex gap-2">
        <Button type="submit">Sauvegarder</Button>
        <Button type="button" variant="default" onClick={onCancel}>
          Annuler
        </Button>
      </div>
    </form>
  )
}
