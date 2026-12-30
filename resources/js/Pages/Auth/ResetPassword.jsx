import { Button, Card, CardBody, CardFooter, CardHeader, Input, Spinner } from "@heroui/react";
import { Head, router } from "@inertiajs/react";
import { IconLock, IconMail } from "@tabler/icons-react";
import { showErrorToast, showSuccessToast } from "@/lib/toastUtlis";
import { useEffect, useState } from "react";

import axios from "axios";
import { usePage } from "@inertiajs/react";

const ResetPassword = () => {
  const { props } = usePage();
  const { VendorNo: initialVendorNo, token: initialToken } = props;

  const [VendorNo, setVendorNo] = useState(initialVendorNo || "");
  const [token, setToken] = useState(initialToken || "");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [isLoading, setIsLoading] = useState(false);
  const [isTokenValid, setIsTokenValid] = useState(true);

  // Validasi awal: jika tidak ada email/token, redirect
  useEffect(() => {
    if (!initialVendorNo || !initialToken) {
      showErrorToast("Link reset password tidak valid");
      router.visit("/login");
    }
  }, [initialVendorNo, initialToken]);

  const handleSubmit = async (e) => {
  e.preventDefault();

  if (password !== passwordConfirmation) {
    showErrorToast("Password dan konfirmasi tidak cocok");
    return;
  }

  if (password.length < 8) {
    showErrorToast("Password minimal 8 karakter");
    return;
  }

  setIsLoading(true);

  try {
    const response = await axios.post("/api/reset-password", {
      VendorNo,
      token,
      password,
      password_confirmation: passwordConfirmation,
    });

    // Sukses
    setIsLoading(false);
    showSuccessToast(response.data.message || "Password berhasil direset");
    setTimeout(() => {
      router.visit("/login"); // Redirect setelah sukses
    }, 1500); // Delay sedikit agar toast terbaca

  } catch (error) {
    setIsLoading(false);

    // Cek apakah error dari Laravel validation atau token invalid
    if (error.response?.status === 422) {
      // Validation error (misal: password terlalu pendek, dll)
      const errors = error.response.data.errors;
      const firstError = Object.values(errors)[0]?.[0] || "Terjadi kesalahan validasi";
      showErrorToast(firstError);
    } else if (error.response?.status === 400 || error.response?.status === 403) {
      // Token tidak valid atau kadaluarsa
      setIsTokenValid(false);
      const errorMsg = error.response.data.message || "Token tidak valid atau sudah kadaluarsa";
      showErrorToast(errorMsg);
    } else {
      // Error lain (server error, network, dll)
      showErrorToast("Terjadi kesalahan. Silakan coba lagi.");
    }
  }
};
  if (!isTokenValid) {
    return (
      <div className="flex items-center justify-center min-h-screen bg-gray-50 px-4">

        <Card className="w-full max-w-md">
          <CardHeader className="flex flex-col items-center py-6">
            <div className="p-3 rounded-full bg-danger-100 text-danger-600">
              <IconLock size={32} />
            </div>
            <h2 className="text-xl font-bold mt-4">Link Tidak Valid</h2>
          </CardHeader>
          <CardBody className="text-center">
            <p className="text-default-600">
              Token reset password tidak valid atau sudah kadaluarsa.
            </p>
            <p className="text-sm text-default-500 mt-2">
              Silakan minta link reset password baru.
            </p>
          </CardBody>
          <CardFooter className="justify-center">
            <Button color="primary" onPress={() => router.visit("/forgot-password")} fullWidth>
              Minta Link Baru
            </Button>
          </CardFooter>
        </Card>
      </div>
    );
  }

  return (
    <div className="flex items-center justify-center min-h-screen bg-gray-50 px-4">
    <Head title="Reset Password" />
      <Card className="w-full max-w-md">
        <CardHeader className="flex flex-col items-center py-6">
          <div className="p-3 rounded-full bg-primary-100 text-primary-600">
            <IconLock size={32} />
          </div>
          <h2 className="text-xl font-bold mt-4">Reset Password</h2>
          <p className="text-sm text-default-500 mt-1">
            Masukkan password baru untuk akun Anda
          </p>
        </CardHeader>

        <form onSubmit={handleSubmit}>
          <CardBody className="space-y-4">
            <Input
              label="Password Baru"
              type="password"
              value={password}
              onValueChange={setPassword}
              isRequired
              variant="bordered"
              description="Minimal 8 karakter"
            />

            <Input
              label="Konfirmasi Password"
              type="password"
              value={passwordConfirmation}
              onValueChange={setPasswordConfirmation}
              isRequired
              variant="bordered"
            />
          </CardBody>

          <CardFooter className="flex flex-col gap-3">
            <Button
              type="submit"
              color="primary"
              isLoading={isLoading}
              isDisabled={isLoading}
              fullWidth
              size="lg"
            >
              {isLoading ? "" : "Reset Password"}
            </Button>

            <Button
              variant="light"
              onPress={() => router.visit("/login")}
              fullWidth
              isDisabled={isLoading}
            >
              Kembali ke Login
            </Button>
          </CardFooter>
        </form>
      </Card>
    </div>
  );
};

export default ResetPassword;
