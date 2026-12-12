import type {HomeOffer} from '../../../contracts/home-offers';
import styles from './catalog-offer-card.module.css';

export default function CatalogOfferCard({offer}:{offer:HomeOffer}){
 const discounted=offer.verified&&offer.discount_pct>0&&offer.discount!=='';
 const rating=offer.review_rating;
 const hasRating=rating!==null&&offer.review_count>0;
 return <article className={styles.card} data-verified="true" data-testid="catalog-offer-card">
  <a className={styles.media} href={offer.url} target="_blank" rel="sponsored noopener noreferrer" aria-label={offer.title}>
   <img data-testid="catalog-offer-image" src={offer.image} alt={offer.image_alt} loading="lazy" decoding="async"/>
   {discounted&&<span className={styles.discount}>{offer.discount}</span>}
   {offer.deal_badge&&<span className={styles.deal}>{offer.deal_badge}</span>}
  </a>
  <div className={styles.body}>
   {offer.brand!==null&&offer.brand.trim()!==''&&<p className={styles.brand} data-testid="catalog-offer-brand">{offer.brand}</p>}
   <h3 className={styles.title}><a href={offer.url} target="_blank" rel="sponsored noopener noreferrer">{offer.title}</a></h3>
   {hasRating&&<p className={styles.rating} aria-label={'Valutazione '+rating.toFixed(1)+' su 5, '+offer.review_count+' recensioni'}><span aria-hidden="true">★</span> {rating.toFixed(1)} <span>({offer.review_count})</span></p>}
   <div className={styles.price}>
    <strong data-testid="catalog-offer-price">{offer.price}</strong>
    {offer.old_price!==null&&<del>{offer.old_price}</del>}
   </div>
   {offer.saving_display!==null&&<p className={styles.saving}>{offer.saving_display}{offer.saving_basis_label?' · '+offer.saving_basis_label:''}</p>}
   {offer.unit_price!==null&&<p className={styles.unit}>{offer.unit_price}</p>}
   {offer.availability_message!==null&&<p className={styles.availability}>{offer.availability_message}</p>}
   <p className={styles.merchant}>{offer.merchant??offer.store}</p>
   <a data-testid="catalog-offer-cta" className={styles.cta} href={offer.url} target="_blank" rel="sponsored noopener noreferrer">Vai all'offerta <span aria-hidden="true">↗</span></a>
  </div>
 </article>;
}
