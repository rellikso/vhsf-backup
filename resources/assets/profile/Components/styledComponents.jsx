import styled from "styled-components";

export const FakeInputFile = styled.label`
  margin-top: 16px;
  display: inline-block;
  background-color: #262836;
  border-radius: 8px;
  text-transform: uppercase;
  padding: 12px 16px;
  font-weight: 600;
  font-size: 14px;
  line-height: 24px;
  letter-spacing: 0.1em;
  color: var(--color-white, #ffffff);
  border: none;
  cursor: pointer;
  transition: all 0.3s;

  &:hover {
    background-color: #262836;
  }

  @media (min-width: 1024px) {
    &:hover {
      background-color: #2f313f;
      transition: all 0.3s;
    }
  }

  @media (max-width: 1023px) {
    &:active {
      background-color: #2f313f;
      transition: all 0.3s;
    }
  }
`;

export const Line = styled.div`
  height: 1px;
  background-color: rgba(255, 255, 255, 0.1);
  margin: 48px 0;
`;

export const LabelSpan = styled.span`
  display: block;
  font-weight: 600;
  font-size: 16px;
  line-height: 24px;
  color: #ffffff;
`;

export const Button = styled.a`
  display: inline-block;
  font-weight: 600;
  font-size: 14px;
  line-height: 24px;
  background-color: #262836;
  color: #ffffff;
  padding: 12px 16px;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  transition: all 0.3s;

  &:hover {
    color: #ffffff;
    background-color: #262836;
  }

  @media (min-width: 1024px) {
    &:hover {
      background-color: #2f313f;
      transition: all 0.3s;
    }
  }

  @media (max-width: 1023px) {
    &:active {
      background-color: #2f313f;
      transition: all 0.3s;
    }
  }
`;
