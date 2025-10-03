import ReactPaginate from "react-paginate";
import styled from "styled-components";

export const PaginateButton = styled.button`
  display: flex;
  justify-content: center;
  align-items: center;
  height: 48px;
  min-width: 48px;
  padding: 0 16px;
  border: 1px solid transparent;
  background-color: #5ef2e3;
  box-shadow:
    0px 4px 8px rgba(0, 0, 0, 0.1),
    0px 4px 24px rgba(94, 242, 227, 0.1);
  border-radius: 8px;
  color: #080a1c;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s;
  outline: none;

  /* @media (max-width: 1100px) {
    padding: 0 15px;
  }

  @media (max-width: 570px) {
    padding: 0 10px;
  } */
`;

const Paginate = styled(ReactPaginate).attrs({
  // You can redefine classes here, if you want.
  activeClassName: "active", // default to "selected"
})`
  display: flex;
  justify-content: flex-start;
  align-items: center;
  list-style-type: none;
  gap: 6px;

  li a {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 48px;
    padding: 0 16px;
    border: 1px solid transparent;
    background-color: var(--color-grey-4, #262836);
    border-radius: 8px;
    color: #ffffff;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s;
    outline: none;

    @media (max-width: 1100px) {
      padding: 0 15px;
    }

    @media (max-width: 570px) {
      padding: 0 10px;
    }
  }
  li a:hover {
    transition: all 0.3s;
    color: #5ef2e3;
  }
  li.break a {
    padding: 10px 0 0 0;
    letter-spacing: 0;
    background: transparent;
    border: none;
    color: #5ef2e3;
    pointer-events: none;
  }
  li.previous a,
  li.next a {
    background-color: #5ef2e3;
    box-shadow:
      0px 4px 8px rgba(0, 0, 0, 0.1),
      0px 4px 24px rgba(94, 242, 227, 0.1);
    color: #080a1c;
  }
  li.previous,
  li.next {
    display: none;
  }
  li.active a {
    border: 1px solid #5ef2e3;
  }
  li.disable,
  li.disabled a {
    display: none;
  }
`;

const Pagination = ({ pages, handlerFunction, forcePage }) => {
  return (
    <Paginate
      breakLabel="..."
      nextLabel={
        <svg
          width="8"
          height="14"
          viewBox="0 0 8 14"
          fill="none"
          xmlns="http://www.w3.org/2000/svg"
        >
          <path
            d="M1 13L7 7L1 1"
            stroke="white"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      }
      forcePage={forcePage}
      onPageChange={(e) => handlerFunction(e.selected)}
      pageRangeDisplayed={5}
      marginPagesDisplayed={2}
      pageCount={pages}
      previousLabel={
        <svg
          width="8"
          height="14"
          viewBox="0 0 8 14"
          fill="none"
          xmlns="http://www.w3.org/2000/svg"
        >
          <g transform="matrix(-1 0 0 -1 8 14)">
            <path
              d="M1 13L7 7L1 1"
              stroke="white"
              strokeLinecap="round"
              strokeLinejoin="round"
            />
          </g>
        </svg>
      }
      renderOnZeroPageCount={null}
    />
  );
};

export default Pagination;
