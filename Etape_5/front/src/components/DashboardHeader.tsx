import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useAuth } from "../context/AuthContext"
import { useNavigate } from "react-router-dom"

export function DashboardHeader() {
  const { logout,user } = useAuth()
  const navigate = useNavigate()

  const handleSelectChange = (value: string) => {
    if (value === "logout") {
      logout()
      navigate("/login", { replace: true })
    } else if (value === "profile") {
      navigate("/profile", { state: { currentUser:user, profileUser:user } })
    }
  }

  return (
    <div className="w-full flex justify-end p-4 border-b border-gray-200">
      <Select onValueChange={handleSelectChange} defaultValue="">
        <SelectTrigger className="w-[140px]">
          <SelectValue placeholder="Paramètres" />
        </SelectTrigger>
        <SelectContent>
          <SelectGroup>
            <SelectLabel>Compte</SelectLabel>
            <SelectItem value="profile">Mon profile</SelectItem>
            <SelectItem value="logout">Se déconnecter</SelectItem>
          </SelectGroup>
        </SelectContent>
      </Select>
    </div>
  )
}