import { ShopProvider } from './lib/shop/store';
import { Router } from './router';
import './app.css';

export default function App() {
  return (
    <ShopProvider>
      <Router>{(props) => <>{props.children}</>}</Router>
    </ShopProvider>
  );
}
