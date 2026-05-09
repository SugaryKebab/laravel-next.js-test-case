export type Role = "admin" | "user";

export type Currency = "TRY" | "USD" | "EUR";

export type OrderStatus = "beklemede" | "tamamlandi" | "iptal";

export interface User {
  id: number;
  name: string;
  email: string;
  role: Role;
}

export interface Product {
  id: number;
  name: string;
  description: string | null;
  price: number;
  stock: number;
  is_active: boolean;
  prices: Record<Currency, number>;
}

export interface CartItem {
  id: number;
  product_id: number;
  name: string;
  quantity: number;
  unit_price: number;
  subtotal: number;
}

export interface Cart {
  id: number;
  user_id: number;
  items: CartItem[];
  total: number;
  currencies: Record<Currency, number>;
}

export interface Order {
  id: number;
  user_id: number;
  total_price: number;
  currency: Currency;
  status: OrderStatus;
  created_at: string;
  user?: { id: number; name: string; email: string; role: Role };
  items: Array<{
    id: number;
    product_id: number;
    quantity: number;
    unit_price: number;
    product?: Product;
  }>;
}

export interface Paginated<T> {
  data: T[];
  current_page: number;
  total: number;
  per_page: number;
  last_page: number;
}
