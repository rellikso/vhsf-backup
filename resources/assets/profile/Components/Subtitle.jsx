import styled from 'styled-components';

const SubtitleElement = styled.h2`
  font-size: 24px;
  line-height: 32px;
  color: #ffffff;
  @media (max-width: 671px) {
    font-size: 20px;
    line-height: 24px;
  }
`;

const Subtitle = ({ text }) => {
  return <SubtitleElement>{text}</SubtitleElement>;
};

export default Subtitle;
